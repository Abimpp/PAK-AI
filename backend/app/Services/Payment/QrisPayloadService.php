<?php

namespace App\Services\Payment;

use InvalidArgumentException;

class QrisPayloadService
{
    public function normalize(string $raw): string
    {
        $normalized = trim(str_replace(["\r", "\n"], '', $raw));

        if ($normalized === '') {
            throw new InvalidArgumentException('Payload QRIS tidak boleh kosong.');
        }

        if (preg_match('/[^\x20-\x7E]/', $normalized) === 1) {
            throw new InvalidArgumentException('Payload QRIS hanya boleh berisi karakter ASCII standar.');
        }

        return $normalized;
    }

    /**
     * @return array<int, array{tag: string, length: int, value: string}>
     */
    public function parseTlv(string $payload): array
    {
        $tags = [];
        $offset = 0;
        $totalLength = strlen($payload);

        while ($offset < $totalLength) {
            if ($offset + 4 > $totalLength) {
                throw new InvalidArgumentException('Format TLV QRIS tidak valid atau terpotong.');
            }

            $tag = substr($payload, $offset, 2);
            $lenStr = substr($payload, $offset + 2, 2);

            if (! ctype_digit($lenStr)) {
                throw new InvalidArgumentException("Panjang nilai untuk tag QRIS {$tag} tidak valid.");
            }

            $length = (int) $lenStr;
            $valueStart = $offset + 4;

            if ($valueStart + $length > $totalLength) {
                throw new InvalidArgumentException("Isi tag QRIS {$tag} melebihi panjang payload.");
            }

            $tags[] = [
                'tag' => $tag,
                'length' => $length,
                'value' => substr($payload, $valueStart, $length),
            ];

            $offset = $valueStart + $length;
        }

        return $tags;
    }

    public function calculateCrc16(string $data): string
    {
        $crc = 0xFFFF;
        $length = strlen($data);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= ord($data[$i]) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /**
     * @return array{normalized: string, merchant_name: string, merchant_city: string, nmid: ?string, is_dynamic: bool}
     */
    public function validateStaticPayload(string $raw): array
    {
        $normalized = $this->normalize($raw);
        $tags = $this->parseTlv($normalized);

        if ($tags === []) {
            throw new InvalidArgumentException('Payload QRIS kosong atau tidak terbaca.');
        }

        $tagMap = [];
        $hasMerchantAccount = false;

        foreach ($tags as $entry) {
            $tagMap[$entry['tag']] = $entry['value'];
            $tagNum = ctype_digit($entry['tag']) ? (int) $entry['tag'] : -1;
            if ($tagNum >= 26 && $tagNum <= 51) {
                $hasMerchantAccount = true;
            }
        }

        $lastTag = $tags[count($tags) - 1];
        if ($lastTag['tag'] !== '63' || $lastTag['length'] !== 4) {
            throw new InvalidArgumentException('Payload QRIS wajib diakhiri checksum CRC-16 (Tag 63 sepanjang 4 karakter).');
        }

        $bodyWithoutCrc = substr($normalized, 0, -4);
        $expectedCrc = $this->calculateCrc16($bodyWithoutCrc);
        if (! hash_equals($expectedCrc, strtoupper($lastTag['value']))) {
            throw new InvalidArgumentException("Checksum CRC-16 QRIS tidak cocok (diharapkan {$expectedCrc}).");
        }

        if (($tagMap['00'] ?? null) !== '01') {
            throw new InvalidArgumentException('Payload Format Indicator (Tag 00) QRIS wajib bernilai 01.');
        }

        if (! $hasMerchantAccount) {
            throw new InvalidArgumentException('Informasi akun merchant (Tag 26–51) tidak ditemukan di payload QRIS.');
        }

        if (($tagMap['53'] ?? null) !== '360') {
            throw new InvalidArgumentException('Mata uang QRIS wajib Rupiah (Tag 53 = 360).');
        }

        if (($tagMap['58'] ?? null) !== 'ID') {
            throw new InvalidArgumentException('Kode negara QRIS wajib Indonesia (Tag 58 = ID).');
        }

        $merchantName = trim((string) ($tagMap['59'] ?? ''));
        if ($merchantName === '') {
            throw new InvalidArgumentException('Nama merchant (Tag 59) tidak ditemukan di payload QRIS.');
        }

        $merchantCity = trim((string) ($tagMap['60'] ?? '')) ?: 'INDONESIA';

        return [
            'normalized' => $normalized,
            'merchant_name' => $merchantName,
            'merchant_city' => $merchantCity,
            'nmid' => $this->extractNmid($tags),
            'is_dynamic' => ($tagMap['01'] ?? '11') === '12',
        ];
    }

    public function convertToDynamic(string $staticPayload, int|float $amount): string
    {
        $info = $this->validateStaticPayload($staticPayload);

        if (! is_int($amount) && floor($amount) !== (float) $amount) {
            throw new InvalidArgumentException('Nominal QRIS harus berupa bilangan bulat Rupiah.');
        }

        $intAmount = (int) round($amount);
        if ($intAmount <= 0) {
            throw new InvalidArgumentException('Nominal QRIS harus lebih dari Rp 0.');
        }

        $amountStr = (string) $intAmount;
        if (strlen($amountStr) > 13) {
            throw new InvalidArgumentException('Nominal QRIS melebihi batas maksimal 13 digit.');
        }

        $tags = $this->parseTlv($info['normalized']);
        $hasTag01 = false;
        foreach ($tags as $entry) {
            if ($entry['tag'] === '01') {
                $hasTag01 = true;
                break;
            }
        }

        $rebuilt = '';
        $insertedAmount = false;

        foreach ($tags as $entry) {
            $tag = $entry['tag'];
            $value = $entry['value'];

            if ($tag === '54' || $tag === '63') {
                continue;
            }

            if ($tag === '01') {
                $rebuilt .= $this->encodeTlv('01', '12');

                continue;
            }

            $rebuilt .= $this->encodeTlv($tag, $value);

            if ($tag === '00' && ! $hasTag01) {
                $rebuilt .= $this->encodeTlv('01', '12');
            }

            if ($tag === '53' && ! $insertedAmount) {
                $rebuilt .= $this->encodeTlv('54', $amountStr);
                $insertedAmount = true;
            }
        }

        if (! $insertedAmount) {
            $rebuilt .= $this->encodeTlv('54', $amountStr);
        }

        $bodyWithCrcHeader = $rebuilt.'6304';

        return $bodyWithCrcHeader.$this->calculateCrc16($bodyWithCrcHeader);
    }

    public function generateDemoPayload(string $merchantName, int $amount, string $reference): string
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal demo QRIS harus lebih dari Rp 0.');
        }

        $cleanName = preg_replace('/[^\x20-\x7E]/', '', trim($merchantName)) ?: 'SERBAI DEMO';
        $cleanName = substr($cleanName, 0, 25);

        $cleanRef = preg_replace('/[^A-Za-z0-9\-]/', '', trim($reference)) ?: 'DEMO';
        $cleanRef = substr($cleanRef, 0, 25);

        $merchantAccount = $this->encodeTlv('00', 'ID.CO.SERBAI.SANDBOX')
            .$this->encodeTlv('01', '936009990000000001')
            .$this->encodeTlv('02', 'ID1020000000001')
            .$this->encodeTlv('03', 'UMI');

        $nationalTag = $this->encodeTlv('00', 'ID.CO.QRIS.WWW')
            .$this->encodeTlv('02', 'ID1020000000001')
            .$this->encodeTlv('03', 'UMI');

        $additionalData = $this->encodeTlv('05', $cleanRef);

        $body = $this->encodeTlv('00', '01')
            .$this->encodeTlv('01', '12')
            .$this->encodeTlv('26', $merchantAccount)
            .$this->encodeTlv('51', $nationalTag)
            .$this->encodeTlv('52', '5812')
            .$this->encodeTlv('53', '360')
            .$this->encodeTlv('54', (string) $amount)
            .$this->encodeTlv('58', 'ID')
            .$this->encodeTlv('59', $cleanName)
            .$this->encodeTlv('60', 'BANDUNG')
            .$this->encodeTlv('62', $additionalData)
            .'6304';

        return $body.$this->calculateCrc16($body);
    }

    private function encodeTlv(string $tag, string $value): string
    {
        return $tag.sprintf('%02d', strlen($value)).$value;
    }

    /**
     * @param  array<int, array{tag: string, length: int, value: string}>  $tags
     */
    private function extractNmid(array $tags): ?string
    {
        foreach ($tags as $entry) {
            if ($entry['tag'] !== '51') {
                continue;
            }

            $nmid = $this->extractSubTagValue($entry['value'], ['02']);
            if ($nmid !== null) {
                return $nmid;
            }
        }

        foreach ($tags as $entry) {
            $tagNum = ctype_digit($entry['tag']) ? (int) $entry['tag'] : -1;
            if ($tagNum < 26 || $tagNum > 45) {
                continue;
            }

            $nmid = $this->extractSubTagValue($entry['value'], ['02', '01']);
            if ($nmid !== null && str_starts_with(strtoupper($nmid), 'ID')) {
                return $nmid;
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $preferredSubTags
     */
    private function extractSubTagValue(string $nestedValue, array $preferredSubTags): ?string
    {
        try {
            $subTags = $this->parseTlv($nestedValue);
        } catch (InvalidArgumentException) {
            return null;
        }

        $subMap = [];
        foreach ($subTags as $sub) {
            $subMap[$sub['tag']] = trim($sub['value']);
        }

        foreach ($preferredSubTags as $subTag) {
            if (! empty($subMap[$subTag])) {
                return $subMap[$subTag];
            }
        }

        return null;
    }
}
