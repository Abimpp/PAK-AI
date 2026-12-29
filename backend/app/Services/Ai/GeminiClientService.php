<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class GeminiClientService
{
    public function isConfigured(): bool
    {
        return trim((string) config('pakai.gemini.api_key', '')) !== '';
    }

    /**
     * Memanggil Gemini REST API dengan 3-model fallback chain dan auto-retry tanpa thinkingConfig bila HTTP 400.
     *
     * @param  array<int, array<string, mixed>>  $contents
     * @param  array<int, array<string, mixed>>  $toolDeclarations
     * @return array{
     *     ok: bool,
     *     model: ?string,
     *     text: string,
     *     function_calls: array<int, array{name: string, args: array<string, mixed>}>,
     *     raw_parts: array<int, array<string, mixed>>,
     *     latency_ms: int,
     *     error: ?string
     * }
     */
    public function generateContent(
        array $contents,
        string $systemInstruction,
        array $toolDeclarations = [],
        int $maxOutputTokens = 1536,
        ?string $thinkingLevel = null
    ): array {
        $apiKey = trim((string) config('pakai.gemini.api_key', ''));
        if ($apiKey === '') {
            return $this->failedResult('GEMINI_API_KEY belum dikonfigurasi.');
        }

        $models = $this->resolveModelChain();
        $timeout = max(5, (int) config('pakai.gemini.timeout_seconds', 40));
        $lastError = 'Gagal menghubungi layanan Gemini.';

        foreach ($models as $model) {
            $startedAt = microtime(true);
            $payload = $this->buildPayload($model, $contents, $systemInstruction, $toolDeclarations, $maxOutputTokens, $thinkingLevel);

            try {
                $response = $this->postModel($model, $apiKey, $payload, $timeout);

                // Auto-retry tanpa thinkingConfig jika model menolak parameter thinkingConfig (HTTP 400)
                if ($response->status() === 400 && isset($payload['generationConfig']['thinkingConfig'])) {
                    unset($payload['generationConfig']['thinkingConfig']);
                    $response = $this->postModel($model, $apiKey, $payload, $timeout);
                }

                $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

                if ($response->successful()) {
                    return $this->parseSuccess($response->json() ?? [], $model, $latencyMs);
                }

                $apiErr = trim((string) ($response->json('error.message') ?? ''));
                $lastError = "HTTP {$response->status()} pada model {$model}"
                    .($apiErr !== '' ? ': '.mb_substr($apiErr, 0, 220) : '');
                if (! in_array($response->status(), [400, 404, 429, 500, 502, 503, 504], true)) {
                    break;
                }
            } catch (ConnectionException $e) {
                $lastError = "Koneksi timeout pada model {$model}: {$e->getMessage()}";
            } catch (\Throwable $e) {
                $lastError = "Kesalahan pada model {$model}: {$e->getMessage()}";
            }
        }

        return $this->failedResult($lastError);
    }

    /**
     * @return array<int, string>
     */
    private function resolveModelChain(): array
    {
        $primary = trim((string) config('pakai.gemini.model', ''));
        $fallbacks = (array) config('pakai.gemini.fallback_models', [
            'gemini-3.5-flash-lite',
            'gemini-flash-lite-latest',
            'gemini-flash-latest',
        ]);

        $chain = [];
        if ($primary !== '') {
            $chain[] = $primary;
        }
        foreach ($fallbacks as $m) {
            $name = trim((string) $m);
            if ($name !== '' && ! in_array($name, $chain, true)) {
                $chain[] = $name;
            }
        }

        return $chain !== [] ? $chain : ['gemini-3.5-flash-lite', 'gemini-flash-lite-latest', 'gemini-flash-latest'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $contents
     * @param  array<int, array<string, mixed>>  $toolDeclarations
     * @return array<string, mixed>
     */
    private function buildPayload(
        string $model,
        array $contents,
        string $systemInstruction,
        array $toolDeclarations,
        int $maxOutputTokens,
        ?string $thinkingLevel
    ): array {
        $isLegacyModel = (bool) preg_match('/gemini-(1\.|2\.)/i', $model);
        $generationConfig = [
            'temperature' => $isLegacyModel ? 0.4 : 1.0,
            'maxOutputTokens' => $maxOutputTokens,
        ];

        if ($thinkingLevel !== null && preg_match('/gemini-3\./i', $model)) {
            $generationConfig['thinkingConfig'] = ['thinkingLevel' => strtoupper($thinkingLevel)];
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => $contents,
            'generationConfig' => $generationConfig,
        ];

        if ($toolDeclarations !== []) {
            $payload['tools'] = [
                ['functionDeclarations' => $toolDeclarations],
            ];
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postModel(string $model, string $apiKey, array $payload, int $timeout): Response
    {
        return Http::withHeaders([
            'x-goog-api-key' => $apiKey,
            'Content-Type' => 'application/json',
        ])
            ->timeout($timeout)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", $payload);
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    private function parseSuccess(array $json, string $model, int $latencyMs): array
    {
        $parts = (array) ($json['candidates'][0]['content']['parts'] ?? []);
        $textChunks = [];
        $functionCalls = [];
        $normalizedParts = [];

        foreach ($parts as $part) {
            if (! is_array($part)) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text'])) {
                $textChunks[] = $part['text'];
            }
            if (isset($part['functionCall']) && is_array($part['functionCall'])) {
                $name = (string) ($part['functionCall']['name'] ?? '');
                $rawArgs = $part['functionCall']['args'] ?? [];
                $args = is_array($rawArgs) ? $rawArgs : [];

                // Pastikan args kosong tetap diserialisasi sebagai JSON object {} (bukan []) saat dikirim balik ke Gemini
                $part['functionCall']['args'] = $args === [] ? (object) [] : $args;

                if ($name !== '') {
                    $functionCalls[] = [
                        'name' => $name,
                        'args' => $args,
                    ];
                }
            }
            $normalizedParts[] = $part;
        }

        return [
            'ok' => true,
            'model' => $model,
            'text' => trim(implode("\n", $textChunks)),
            'function_calls' => $functionCalls,
            'raw_parts' => $normalizedParts,
            'latency_ms' => $latencyMs,
            'error' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function failedResult(string $error): array
    {
        return [
            'ok' => false,
            'model' => null,
            'text' => '',
            'function_calls' => [],
            'raw_parts' => [],
            'latency_ms' => 0,
            'error' => $error,
        ];
    }
}
