<?php

namespace Tests\Unit;

use App\Services\Payment\QrisPayloadService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class QrisPayloadServiceTest extends TestCase
{
    private QrisPayloadService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new QrisPayloadService;
    }

    private function buildSampleStaticQris(bool $includeTag01 = true, bool $includeTip = false): string
    {
        $tlv = static fn (string $tag, string $val): string => $tag.sprintf('%02d', strlen($val)).$val;

        $merchantAccount = $tlv('00', 'ID.CO.BANK.WWW')
            .$tlv('01', '936000010000123456')
            .$tlv('02', 'ID1020012345678')
            .$tlv('03', 'UMI');

        $nationalTag = $tlv('00', 'ID.CO.QRIS.WWW')
            .$tlv('02', 'ID1020012345678')
            .$tlv('03', 'UMI');

        $body = $tlv('00', '01')
            .($includeTag01 ? $tlv('01', '11') : '')
            .$tlv('26', $merchantAccount)
            .$tlv('51', $nationalTag)
            .$tlv('52', '5812')
            .$tlv('53', '360')
            .($includeTip ? $tlv('55', '01') : '')
            .$tlv('58', 'ID')
            .$tlv('59', 'Ayam Geprek Mas Beni')
            .$tlv('60', 'BANDUNG')
            .'6304';

        return $body.$this->service->calculateCrc16($body);
    }

    public function test_crc16_ccitt_false_matches_standard_vector(): void
    {
        $this->assertSame('29B1', $this->service->calculateCrc16('123456789'));
    }

    public function test_validates_static_payload_and_extracts_merchant_and_nmid(): void
    {
        $payload = $this->buildSampleStaticQris();
        $info = $this->service->validateStaticPayload($payload);

        $this->assertSame('Ayam Geprek Mas Beni', $info['merchant_name']);
        $this->assertSame('BANDUNG', $info['merchant_city']);
        $this->assertSame('ID1020012345678', $info['nmid']);
        $this->assertFalse($info['is_dynamic']);
    }

    public function test_converts_static_to_dynamic_preserving_spaces_and_tip_tag(): void
    {
        $static = $this->buildSampleStaticQris(includeTag01: true, includeTip: true);
        $dynamic = $this->service->convertToDynamic($static, 45000);

        $info = $this->service->validateStaticPayload($dynamic);
        $this->assertTrue($info['is_dynamic']);
        $this->assertSame('Ayam Geprek Mas Beni', $info['merchant_name']);

        $tags = collect($this->service->parseTlv($dynamic))->keyBy('tag');
        $this->assertSame('12', $tags['01']['value']);
        $this->assertSame('45000', $tags['54']['value']);
        $this->assertSame('01', $tags['55']['value']);
    }

    public function test_inserts_tag_01_when_missing_in_static_payload(): void
    {
        $staticWithout01 = $this->buildSampleStaticQris(includeTag01: false);
        $dynamic = $this->service->convertToDynamic($staticWithout01, 22000);

        $info = $this->service->validateStaticPayload($dynamic);
        $this->assertTrue($info['is_dynamic']);

        $tags = collect($this->service->parseTlv($dynamic))->keyBy('tag');
        $this->assertSame('12', $tags['01']['value']);
        $this->assertSame('22000', $tags['54']['value']);
    }

    public function test_extracts_nmid_fallback_from_tag_26_when_tag_51_absent(): void
    {
        $tlv = static fn (string $tag, string $val): string => $tag.sprintf('%02d', strlen($val)).$val;
        $merchant = $tlv('00', 'ID.CO.E-WALLET.WWW').$tlv('02', 'ID2020099988877');
        $body = $tlv('00', '01').$tlv('01', '11').$tlv('26', $merchant).$tlv('53', '360').$tlv('58', 'ID').$tlv('59', 'WARUNG SARI').'6304';
        $payload = $body.$this->service->calculateCrc16($body);

        $info = $this->service->validateStaticPayload($payload);
        $this->assertSame('ID2020099988877', $info['nmid']);
    }

    public function test_rejects_invalid_crc_non_ascii_wrong_currency_and_bad_amount(): void
    {
        $valid = $this->buildSampleStaticQris();
        $badCrc = substr($valid, 0, -4).'0000';

        $this->expectException(InvalidArgumentException::class);
        $this->service->validateStaticPayload($badCrc);
    }

    public function test_rejects_non_ascii_and_invalid_amounts(): void
    {
        $valid = $this->buildSampleStaticQris();

        foreach ([0, -1000, 12500.5, 10000000000000] as $invalidAmount) {
            try {
                $this->service->convertToDynamic($valid, $invalidAmount);
                $this->fail('Expected InvalidArgumentException for amount '.$invalidAmount);
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }

        $this->expectException(InvalidArgumentException::class);
        $this->service->normalize($valid.'✓');
    }

    public function test_rejects_wrong_currency(): void
    {
        $tlv = static fn (string $tag, string $val): string => $tag.sprintf('%02d', strlen($val)).$val;
        $merchant = $tlv('00', 'ID.CO.BANK').$tlv('02', 'ID10200');
        $body = $tlv('00', '01').$tlv('26', $merchant).$tlv('53', '840').$tlv('58', 'ID').$tlv('59', 'DEMO').'6304';
        $usd = $body.$this->service->calculateCrc16($body);

        $this->expectException(InvalidArgumentException::class);
        $this->service->validateStaticPayload($usd);
    }

    public function test_generate_demo_payload_produces_valid_dynamic_qris(): void
    {
        $demo = $this->service->generateDemoPayload('Ayam Geprek Mas Beni', 37000, 'INV-20261230-ABC12');
        $info = $this->service->validateStaticPayload($demo);

        $this->assertTrue($info['is_dynamic']);
        $this->assertSame('Ayam Geprek Mas Beni', $info['merchant_name']);
        $this->assertSame('ID1020000000001', $info['nmid']);
    }
}
