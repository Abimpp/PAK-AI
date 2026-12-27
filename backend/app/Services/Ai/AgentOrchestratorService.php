<?php

namespace App\Services\Ai;

use App\Enums\AgentExecutionStatus;
use App\Enums\AiRecommendationType;
use App\Enums\ChatSender;
use App\Enums\PromotionSource;
use App\Enums\PromotionStatus;
use App\Enums\PromotionType;
use App\Enums\RecommendationStatus;
use App\Models\AgentExecutionLog;
use App\Models\AiRecommendation;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\ProfitTarget;
use App\Models\Promotion;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Promotion\PromotionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AgentOrchestratorService
{
    public function __construct(
        public GeminiClientService $gemini,
        public AgentToolRegistry $toolRegistry,
        public BundleAnalyzerService $bundleAnalyzer,
        public IngredientSimulationService $simulationService,
        public DeterministicFallbackEngine $fallback,
        public PromotionService $promotionService,
    ) {}

    /**
     * Workflow Screen 5A: Auto-Generate 1 Rekomendasi Bundling dengan penjagaan keras maks. 5 pending + Jejak Eksekusi Agen.
     */
    public function generateBundlingRecommendation(Restaurant $restaurant, User $user): AiRecommendation
    {
        $maxSlots = (int) config('pakai.ai.max_pending_promo_recommendations', 5);
        $pendingCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();

        if ($pendingCount >= $maxSlots) {
            throw ValidationException::withMessages([
                'quota' => "Kuota rekomendasi promo AI sudah penuh ({$pendingCount}/{$maxSlots}). Setujui atau tolak salah satu usulan terlebih dahulu.",
            ]);
        }

        $logs = [];

        // Step 1: Query performa penjualan nyata
        $t1 = microtime(true);
        $salesData = $this->toolRegistry->execute($restaurant, $user, 'query_sales_performance', ['period' => 'month']);
        $logs[] = [
            'step_order' => 1,
            'tool_name' => 'query_sales_performance',
            'input_payload' => ['period' => 'month'],
            'output_summary' => [
                'paid_transactions' => $salesData['paid_transactions'] ?? 0,
                'best_seller' => $salesData['best_sellers'][0]['name'] ?? '-',
                'worst_seller' => $salesData['worst_sellers'][0]['name'] ?? '-',
            ],
            'status' => AgentExecutionStatus::Success,
            'latency_ms' => max(1, (int) round((microtime(true) - $t1) * 1000)),
        ];

        // Step 2: Analisis pasangan Support & Lift + Cold-Start Margin Pairing
        $t2 = microtime(true);
        $bundleAnalysis = $this->bundleAnalyzer->analyze($restaurant, 0.30, 5);
        $candidates = $bundleAnalysis['candidates'];
        $logs[] = [
            'step_order' => 2,
            'tool_name' => 'analyze_bundle_pairs',
            'input_payload' => ['min_margin' => 0.30],
            'output_summary' => [
                'candidates_found' => count($candidates),
                'total_invoices' => $bundleAnalysis['total_invoices'],
            ],
            'status' => $candidates !== [] ? AgentExecutionStatus::Success : AgentExecutionStatus::Fallback,
            'latency_ms' => max(1, (int) round((microtime(true) - $t2) * 1000)),
        ];

        if ($candidates === []) {
            throw ValidationException::withMessages([
                'bundle' => 'Belum ada kombinasi produk baru yang memenuhi batas margin aman. Tambahkan menu aktif atau tinjau promo yang sudah ada.',
            ]);
        }

        $chosen = $candidates[0];
        $narrated = $this->fallback->narrateBundle($chosen);
        $step3Status = AgentExecutionStatus::Fallback;
        $step3Model = 'deterministic-fallback';
        $t3 = microtime(true);

        // Step 3: Penalaran & copywriting strategi oleh Gemini API (jika dikonfigurasi)
        if ($this->gemini->isConfigured()) {
            $system = 'Kamu adalah konsultan strategi promo UMKM restoran Indonesia untuk PAK-AI. '
                .'Diberikan 1 kandidat paket bundling yang sudah dihitung HPP dan marginnya secara presisi oleh sistem. '
                .'Balas HANYA dalam format JSON valid tanpa markdown fence dengan kunci: '
                .'{"title": "nama paket menarik maks 65 karakter", "explanation": "alasan bisnis konkret 2 kalimat Bahasa Indonesia memakai angka yang diberikan", "strategy_tag": "label singkat 2-3 kata"}. '
                .'Dilarang mengarang angka harga atau margin di luar data yang diberikan.';

            $prompt = 'Restoran: '.$restaurant->name."\nData kandidat bundling terverifikasi:\n".json_encode($chosen, JSON_UNESCAPED_UNICODE);
            $aiResp = $this->gemini->generateContent(
                [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                $system,
                [],
                512
            );

            if ($aiResp['ok'] && $aiResp['text'] !== '') {
                $parsed = $this->extractJsonObject($aiResp['text']);
                if (is_array($parsed) && ! empty($parsed['title']) && ! empty($parsed['explanation'])) {
                    $narrated = [
                        'title' => mb_substr(trim((string) $parsed['title']), 0, 120),
                        'explanation' => mb_substr(trim((string) $parsed['explanation']), 0, 600),
                        'strategy_tag' => mb_substr(trim((string) ($parsed['strategy_tag'] ?? $chosen['strategy_tag'])), 0, 40),
                    ];
                    $step3Status = AgentExecutionStatus::Success;
                    $step3Model = (string) $aiResp['model'];
                }
            }
        }

        $logs[] = [
            'step_order' => 3,
            'tool_name' => 'propose_bundling_promo',
            'input_payload' => [
                'pending_slot_check' => ($pendingCount + 1)."/{$maxSlots}",
                'engine' => $step3Model,
            ],
            'output_summary' => [
                'status' => 'pending_owner_approval',
                'promo_price' => $chosen['promo_price'],
                'estimated_margin' => $chosen['estimated_margin'],
            ],
            'status' => $step3Status,
            'latency_ms' => max(1, (int) round((microtime(true) - $t3) * 1000)),
        ];

        $activeTarget = ProfitTarget::forRestaurant($restaurant)->latest('end_date')->first();

        return DB::transaction(function () use ($restaurant, $user, $activeTarget, $chosen, $narrated, $logs): AiRecommendation {
            $rec = AiRecommendation::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => $user->id,
                'profit_target_id' => $activeTarget?->id,
                'type' => AiRecommendationType::Bundling,
                'status' => RecommendationStatus::Pending,
                'title' => $narrated['title'],
                'explanation' => $narrated['explanation'],
                'cost_snapshot' => $chosen['total_hpp'],
                'recommendation_data' => [
                    'strategy_tag' => $narrated['strategy_tag'],
                    'normal_price' => $chosen['normal_price'],
                    'promo_price' => $chosen['promo_price'],
                    'estimated_margin' => $chosen['estimated_margin'],
                    'support' => $chosen['support'],
                    'lift' => $chosen['lift'],
                    'items' => $chosen['items'],
                ],
            ]);

            foreach ($logs as $logRow) {
                AgentExecutionLog::create(array_merge($logRow, [
                    'restaurant_id' => $restaurant->id,
                    'user_id' => $user->id,
                    'recommendation_id' => $rec->id,
                    'workflow_type' => 'bundling',
                ]));
            }

            return $rec->load('executionLogs');
        });
    }

    /**
     * Gerbang Human-in-the-Loop: menyetujui rekomendasi bundling dan otomatis mengaktifkannya di tabel promotions.
     *
     * @param  array{title?: string, promo_price?: float|int, start_date?: ?string, end_date?: ?string}  $overrides
     */
    public function approveBundlingRecommendation(AiRecommendation $recommendation, User $user, array $overrides = []): Promotion
    {
        if ($recommendation->status !== RecommendationStatus::Pending) {
            throw ValidationException::withMessages([
                'recommendation' => 'Rekomendasi ini sudah diproses sebelumnya.',
            ]);
        }

        $data = (array) ($recommendation->recommendation_data ?? []);
        $items = (array) ($data['items'] ?? []);
        if ($items === []) {
            throw ValidationException::withMessages([
                'recommendation' => 'Data item produk pada rekomendasi ini tidak lengkap.',
            ]);
        }

        $title = trim((string) ($overrides['title'] ?? $recommendation->title));
        $promoPrice = (float) ($overrides['promo_price'] ?? ($data['promo_price'] ?? 0));
        $startDate = ! empty($overrides['start_date']) ? $overrides['start_date'].' 00:00:00' : now('Asia/Jakarta');
        $endDate = ! empty($overrides['end_date']) ? $overrides['end_date'].' 23:59:59' : now('Asia/Jakarta')->addDays(30);

        return DB::transaction(function () use ($recommendation, $user, $title, $promoPrice, $startDate, $endDate, $items, $data): Promotion {
            $promotion = $this->promotionService->create($recommendation->restaurant, $user, [
                'name' => $title,
                'description' => $recommendation->explanation,
                'type' => PromotionType::Bundling,
                'source' => PromotionSource::Ai,
                'promo_price' => $promoPrice,
                'status' => PromotionStatus::Approved,
                'recommendation_id' => $recommendation->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'items' => array_map(fn (array $item): array => [
                    'product_id' => (string) $item['product_id'],
                    'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                    'item_role' => (string) ($item['item_role'] ?? 'item'),
                ], $items),
            ]);

            $data['promo_price'] = $promoPrice;
            $recommendation->update([
                'title' => $title,
                'status' => RecommendationStatus::Approved,
                'recommendation_data' => $data,
            ]);

            return $promotion;
        });
    }

    public function rejectRecommendation(AiRecommendation $recommendation): AiRecommendation
    {
        if ($recommendation->status !== RecommendationStatus::Pending) {
            throw ValidationException::withMessages([
                'recommendation' => 'Rekomendasi ini sudah diproses sebelumnya.',
            ]);
        }

        $recommendation->update(['status' => RecommendationStatus::Rejected]);

        return $recommendation->refresh();
    }

    /**
     * Multi-step Agentic Chat Loop untuk AI Business Chatbot (Screen 6).
     */
    public function runChatTurn(ChatSession $session, User $user, string $message): ChatMessage
    {
        $restaurant = $session->restaurant;
        $cleanMessage = trim($message);

        ChatMessage::create([
            'session_id' => $session->id,
            'sender' => ChatSender::User,
            'message' => $cleanMessage,
        ]);

        // Perbarui judul sesi otomatis bila masih baru
        if ($session->messages()->count() <= 1) {
            $session->update(['title' => mb_substr($cleanMessage, 0, 80)]);
        }

        $system = 'Kamu adalah Asisten Bisnis AI resmi PAK-AI untuk UMKM restoran Indonesia ("'.$restaurant->name.'"). '
            .'Aturan wajib: '
            .'1) Jawab dalam Bahasa Indonesia natural, ringkas, dan berbasis data aktual dari tool — DILARANG mengarang angka omzet, HPP, atau stok. '
            .'2) Selalu panggil tool yang relevan saat ditanya soal penjualan, best/worst seller, arus kas, target profit, stok/harga bahan, resep, atau bundling. '
            .'3) PAK-AI gratis Rp 0 (tidak memotong harga POS). Namun jika Owner bertanya simulasi harga tayang GoFood/GrabFood/ShopeeFood, WAJIB panggil tool simulate_delivery_price memakai komisi ojol dari Owner. '
            .'4) Jangan pernah mengklaim promo/harga/resep sudah langsung aktif; seluruh usulan promo wajib melalui antrean persetujuan Owner (maks. 5 slot pending).';

        $history = $session->messages()->latest('created_at')->limit(10)->get()->reverse()->values();
        $contents = $history->map(fn (ChatMessage $m): array => [
            'role' => $m->sender === ChatSender::User ? 'user' : 'model',
            'parts' => [['text' => $m->message]],
        ])->all();

        $toolTraces = [];
        $widgetMetadata = null;
        $replyText = '';
        $usedFallback = false;

        if ($this->gemini->isConfigured()) {
            $declarations = $this->toolRegistry->declarations();
            $maxSteps = 5;

            for ($step = 1; $step <= $maxSteps; $step++) {
                $resp = $this->gemini->generateContent($contents, $system, $declarations, 2048);

                if (! $resp['ok']) {
                    $usedFallback = true;
                    break;
                }

                if ($resp['function_calls'] === []) {
                    $replyText = $resp['text'];
                    break;
                }

                $contents[] = ['role' => 'model', 'parts' => $resp['raw_parts']];
                $functionResponses = [];

                foreach ($resp['function_calls'] as $call) {
                    $tStart = microtime(true);
                    $toolOut = $this->toolRegistry->execute($restaurant, $user, $call['name'], $call['args']);
                    $latency = max(1, (int) round((microtime(true) - $tStart) * 1000));

                    if ($call['name'] === 'render_analytics_widget' && isset($toolOut['widget_type'])) {
                        $widgetMetadata = $toolOut;
                    }

                    $trace = [
                        'step_order' => count($toolTraces) + 1,
                        'tool_name' => $call['name'],
                        'input_payload' => $call['args'],
                        'output_summary' => $this->compactSummary($toolOut),
                        'status' => isset($toolOut['error']) ? AgentExecutionStatus::Error : AgentExecutionStatus::Success,
                        'latency_ms' => $latency,
                    ];
                    $toolTraces[] = $trace;

                    AgentExecutionLog::create(array_merge($trace, [
                        'restaurant_id' => $restaurant->id,
                        'user_id' => $user->id,
                        'session_id' => $session->id,
                        'workflow_type' => 'chatbot',
                    ]));

                    $functionResponses[] = [
                        'functionResponse' => [
                            'name' => $call['name'],
                            'response' => ['result' => $toolOut],
                        ],
                    ];
                }

                $contents[] = ['role' => 'user', 'parts' => $functionResponses];
            }
        } else {
            $usedFallback = true;
        }

        if ($usedFallback || trim($replyText) === '') {
            [$replyText, $fallbackWidget, $fallbackTraces] = $this->runDeterministicChatFallback($restaurant, $user, $session, $cleanMessage);
            if ($widgetMetadata === null) {
                $widgetMetadata = $fallbackWidget;
            }
            $toolTraces = array_merge($toolTraces, $fallbackTraces);
        }

        $metadata = $widgetMetadata ?? [];
        if ($toolTraces !== []) {
            $metadata['tool_traces'] = array_map(fn (array $t): array => [
                'tool_name' => $t['tool_name'],
                'latency_ms' => $t['latency_ms'],
                'status' => $t['status'] instanceof AgentExecutionStatus ? $t['status']->value : (string) $t['status'],
            ], $toolTraces);
        }

        return ChatMessage::create([
            'session_id' => $session->id,
            'sender' => ChatSender::Ai,
            'message' => $replyText,
            'metadata' => $metadata !== [] ? $metadata : null,
        ]);
    }

    /**
     * @return array{0: string, 1: ?array<string, mixed>, 2: array<int, array<string, mixed>>}
     */
    private function runDeterministicChatFallback(Restaurant $restaurant, User $user, ChatSession $session, string $message): array
    {
        $lower = mb_strtolower($message);
        $outputs = [];
        $traces = [];
        $widget = null;

        $runTool = function (string $name, array $args = []) use ($restaurant, $user, $session, &$outputs, &$traces): array {
            $t0 = microtime(true);
            $res = $this->toolRegistry->execute($restaurant, $user, $name, $args);
            $latency = max(1, (int) round((microtime(true) - $t0) * 1000));
            $outputs[$name] = $res;

            $trace = [
                'step_order' => count($traces) + 1,
                'tool_name' => $name,
                'input_payload' => $args,
                'output_summary' => $this->compactSummary($res),
                'status' => AgentExecutionStatus::Fallback,
                'latency_ms' => $latency,
            ];
            $traces[] = $trace;

            AgentExecutionLog::create(array_merge($trace, [
                'restaurant_id' => $restaurant->id,
                'user_id' => $user->id,
                'session_id' => $session->id,
                'workflow_type' => 'chatbot',
            ]));

            return $res;
        };

        if (preg_match('/(gofood|grabfood|shopeefood|ojol|komisi)/i', $lower)) {
            $runTool('simulate_delivery_price', [
                'target_net_revenue' => 20000,
                'commission_percent' => 20,
                'discount_percent' => 0,
            ]);
        }

        if (preg_match('/(best|worst|terlaris|sepi|omzet|jual|bundling|paket|jam)/i', $lower)) {
            $runTool('query_sales_performance', ['period' => 'month']);
            $widget = $this->toolRegistry->buildWidgetPayload($restaurant, 'sales_ranking');
        }

        if (preg_match('/(kas|profit|laba|target|rugi|pengeluaran|margin|saldo)/i', $lower)) {
            $runTool('query_cashflow_and_target', ['period' => 'month']);
        }

        if (preg_match('/(bahan|stok|cabai|minyak|naik|harga|alternatif|susut)/i', $lower)) {
            $runTool('detect_ingredient_anomalies');
        }

        if ($outputs === []) {
            $runTool('query_sales_performance', ['period' => 'month']);
            $runTool('list_products_with_hpp');
            $widget = $this->toolRegistry->buildWidgetPayload($restaurant, 'sales_ranking');
        }

        return [$this->fallback->narrateChatReply($message, $outputs), $widget, $traces];
    }

    /**
     * @return ?array<string, mixed>
     */
    private function extractJsonObject(string $raw): ?array
    {
        $trimmed = trim($raw);
        $trimmed = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $trimmed) ?? $trimmed;
        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $trimmed, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function compactSummary(array $data): array
    {
        $summary = [];
        foreach (array_slice($data, 0, 5, true) as $k => $v) {
            if (is_scalar($v) || $v === null) {
                $summary[$k] = $v;
            } elseif (is_array($v)) {
                $summary[$k] = count($v).' item';
            }
        }

        return $summary;
    }
}
