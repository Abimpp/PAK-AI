<?php
namespace App\Http\Controllers;

use App\Services\CuanJujur\Agent;
use App\Services\CuanJujur\BusinessCalculator;
use App\Services\CuanJujur\RecipeImporter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CuanJujurController extends Controller
{
    public function index(Agent $agent)
    {
        $menus = $agent->menus();
        $menusById = collect($menus)->keyBy('menu_id')->all();
        $cashTxs = DB::table('cj_cash_transactions')->orderByDesc('tx_date')->orderByDesc('id')->get();
        $openingBalance = (float) session('cj_opening_balance', 0);
        $currentPeriod = date('Y-m');
        $profitTarget = (float) (DB::table('cj_profit_targets')->where('period', $currentPeriod)->value('target_profit') ?? 0);

        $sales = DB::table('cj_sales')->orderByDesc('sale_date')->orderByDesc('id')->limit(20)->get();
        $saleDetailsBySale = DB::table('cj_sale_details as d')
            ->join('cj_menus as m', 'm.id', '=', 'd.menu_id')
            ->whereIn('d.sale_id', $sales->pluck('id'))
            ->get(['d.*', 'm.name as menu_name'])
            ->groupBy('sale_id');

        $paidDetails = DB::table('cj_sale_details as d')
            ->join('cj_sales as s', 's.id', '=', 'd.sale_id')
            ->where('s.status', 'paid')
            ->get(['d.sale_id', 'd.menu_id']);

        return view('cuanjujur.index', [
            'menus' => $menus,
            'ingredients' => DB::table('cj_ingredients')->get(),
            'recipeItems' => DB::table('cj_recipe_items as r')
                ->join('cj_ingredients as i', 'i.id', '=', 'r.ingredient_id')
                ->get(['r.menu_id', 'r.qty', 'i.name', 'i.brand', 'i.unit', 'i.unit_price', 'i.waste_rate', 'i.quality_score'])
                ->groupBy('menu_id'),
            'alternatives' => DB::table('cj_alternatives as a')
                ->join('cj_ingredients as sub', 'sub.id', '=', 'a.substitute_id')
                ->get(['a.id as alt_id', 'a.ingredient_id', 'sub.name', 'sub.brand'])
                ->groupBy('ingredient_id'),
            'priceHistoryCharts' => $this->buildPriceHistoryCharts(),
            'proposals' => DB::table('cj_proposals as p')->join('cj_menus as m', 'm.id', '=', 'p.menu_id')
                ->orderByDesc('p.id')->limit(10)->get(['p.*', 'm.name']),
            'logs' => DB::table('cj_agent_logs')->orderByDesc('id')->limit(10)->get(),
            'chatHistory' => session('cj_chat', []),
            'selectedMenuId' => session('cj_chat_menu_id'),
            'cashTxs' => $cashTxs,
            'cashSummary' => BusinessCalculator::cashSummary($cashTxs, $openingBalance),
            'openingBalance' => $openingBalance,
            'sales' => $sales,
            'saleDetailsBySale' => $saleDetailsBySale,
            'autoBundles' => BusinessCalculator::bundleRecommendationsFromSales($paidDetails, $menusById),
            'currentPeriod' => $currentPeriod,
            'profitTarget' => $profitTarget,
            'bundles' => DB::table('cj_bundles as b')
                ->join('cj_menus as ma', 'ma.id', '=', 'b.menu_a_id')
                ->join('cj_menus as mb', 'mb.id', '=', 'b.menu_b_id')
                ->orderByDesc('b.id')
                ->get(['b.*', 'ma.name as menu_a_name', 'mb.name as menu_b_name']),
            'simResults' => session('cj_sim_results', []),
            'simSlots' => session('cj_sim_slots', []),
            'simMenuId' => session('cj_sim_menu_id'),
            'simAiNote' => session('cj_sim_ai_note'),
            'recipeRefCount' => DB::table('cj_recipe_references')->count(),
        ]);
    }

    public function storeMenu(Request $r)
    {
        $d = $this->validateMenuRequest($r);
        $name = trim($d['name']);
        if ($this->menuNameExists($name)) {
            return back()->withInput()->withErrors(['name' => "Menu \"{$name}\" sudah ada. Tidak boleh ganda; gunakan Edit menu untuk mengubahnya."]);
        }

        $targetMargin = round(((float) ($d['target_margin_percent'] ?? 30)) / 100, 2);
        $imageUrl = $this->resolveMenuPhoto($r);

        DB::transaction(function () use ($d, $name, $targetMargin, $imageUrl) {
            $menuId = DB::table('cj_menus')->insertGetId([
                'name' => $name,
                'price' => (int) $d['price'],
                'packaging' => (int) ($d['packaging'] ?? 0),
                'batch_portions' => (int) ($d['batch_portions'] ?? 1),
                'labor_cost' => (int) ($d['labor_cost'] ?? 0),
                'overhead_cost' => (int) ($d['overhead_cost'] ?? 0),
                'fixed_cost_monthly' => (int) ($d['fixed_cost_monthly'] ?? 0),
                'target_margin' => $targetMargin,
                'instructions' => trim((string) ($d['instructions'] ?? '')) ?: null,
                'image_url' => $imageUrl,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->syncMenuRecipeItems($menuId, $d['items']);
        });

        return back()->with('msg', "Menu \"{$name}\" berhasil ditambahkan.");
    }

    public function updateMenu(Request $r, int $id)
    {
        $menu = DB::table('cj_menus')->find($id);
        if (!$menu) {
            return back()->with('msg', 'Menu tidak ditemukan.');
        }

        $d = $this->validateMenuRequest($r);
        $name = trim($d['name']);
        if ($this->menuNameExists($name, $id)) {
            return back()->withInput()->withErrors(['name' => "Menu \"{$name}\" sudah ada. Tidak boleh ganda."]);
        }

        $targetMargin = round(((float) ($d['target_margin_percent'] ?? 30)) / 100, 2);
        $imageUrl = $this->resolveMenuPhoto($r, $menu->image_url);

        DB::transaction(function () use ($id, $d, $name, $targetMargin, $imageUrl) {
            DB::table('cj_menus')->where('id', $id)->update([
                'name' => $name,
                'price' => (int) $d['price'],
                'packaging' => (int) ($d['packaging'] ?? 0),
                'batch_portions' => (int) ($d['batch_portions'] ?? 1),
                'labor_cost' => (int) ($d['labor_cost'] ?? 0),
                'overhead_cost' => (int) ($d['overhead_cost'] ?? 0),
                'fixed_cost_monthly' => (int) ($d['fixed_cost_monthly'] ?? 0),
                'target_margin' => $targetMargin,
                'instructions' => trim((string) ($d['instructions'] ?? '')) ?: null,
                'image_url' => $imageUrl,
                'updated_at' => now(),
            ]);

            $this->syncMenuRecipeItems($id, $d['items']);
        });

        return back()->with('msg', "Menu \"{$name}\" berhasil diperbarui.");
    }

    public function deleteMenu(int $id)
    {
        $menu = DB::table('cj_menus')->find($id);
        if (!$menu) {
            return back()->with('msg', 'Menu tidak ditemukan.');
        }

        $this->deleteLocalMenuPhoto($menu->image_url);
        DB::transaction(function () use ($id) {
            DB::table('cj_recipe_items')->where('menu_id', $id)->delete();
            DB::table('cj_proposals')->where('menu_id', $id)->delete();
            DB::table('cj_bundles')->where('menu_a_id', $id)->orWhere('menu_b_id', $id)->delete();
            DB::table('cj_menus')->where('id', $id)->delete();
        });

        return back()->with('msg', "Menu \"{$menu->name}\" berhasil dihapus.");
    }

    private function validateMenuRequest(Request $r): array
    {
        return $r->validate([
            'name' => 'required|string|max:120',
            'price' => 'required|integer|min:1|max:10000000',
            'packaging' => 'nullable|integer|min:0|max:1000000',
            'batch_portions' => 'nullable|integer|min:1|max:10000',
            'labor_cost' => 'nullable|integer|min:0|max:10000000',
            'overhead_cost' => 'nullable|integer|min:0|max:10000000',
            'fixed_cost_monthly' => 'nullable|integer|min:0|max:100000000',
            'target_margin_percent' => 'nullable|numeric|min:1|max:90',
            'instructions' => 'nullable|string|max:4000',
            'image_url' => 'nullable|string|max:500',
            'image_file' => 'nullable|image|max:2048',
            'items' => 'required|array|min:1',
            'items.*.ingredient_id' => 'nullable|integer|distinct|exists:cj_ingredients,id',
            'items.*.name' => 'required_without:items.*.ingredient_id|nullable|string|max:120',
            'items.*.brand' => 'nullable|string|max:80',
            'items.*.unit' => 'nullable|string|max:10',
            'items.*.unit_price' => 'nullable|numeric|gt:0|max:1000000',
            'items.*.qty' => 'required|numeric|gt:0|max:100000',
        ]);
    }

    private function menuNameExists(string $name, ?int $ignoreId = null): bool
    {
        return DB::table('cj_menus')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function syncMenuRecipeItems(int $menuId, array $items): void
    {
        DB::table('cj_recipe_items')->where('menu_id', $menuId)->delete();

        $merged = [];
        foreach ($items as $item) {
            $qty = (float) ($item['qty'] ?? 0);
            if ($qty <= 0) continue;

            $ingId = !empty($item['ingredient_id']) ? (int) $item['ingredient_id'] : null;
            if (!$ingId) {
                $itemName = trim((string) ($item['name'] ?? ''));
                if ($itemName === '') continue;
                $brand = trim((string) ($item['brand'] ?? ''));

                $q = DB::table('cj_ingredients')->whereRaw('LOWER(name) = ?', [mb_strtolower($itemName)]);
                if ($brand !== '') {
                    $q->whereRaw('LOWER(COALESCE(brand, \'\')) = ?', [mb_strtolower($brand)]);
                } else {
                    $q->whereNull('brand');
                }
                $ingId = $q->value('id');

                if (!$ingId && $brand === '' && empty($item['unit_price'])) {
                    $ingId = DB::table('cj_ingredients')
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($itemName)])
                        ->value('id');
                }

                if ($ingId && !empty($item['unit_price'])) {
                    DB::table('cj_ingredients')->where('id', $ingId)->update([
                        'unit_price' => (float) $item['unit_price'],
                        'updated_at' => now(),
                    ]);
                }

                if (!$ingId) {
                    $ingId = DB::table('cj_ingredients')->insertGetId([
                        'name' => $itemName,
                        'brand' => $brand !== '' ? $brand : null,
                        'unit' => trim((string) ($item['unit'] ?? 'gram')) ?: 'gram',
                        'unit_price' => max(1, (float) ($item['unit_price'] ?? 1)),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $merged[$ingId] = ($merged[$ingId] ?? 0) + $qty;
        }

        foreach ($merged as $ingId => $qty) {
            DB::table('cj_recipe_items')->insert([
                'menu_id' => $menuId,
                'ingredient_id' => $ingId,
                'qty' => $qty,
            ]);
        }
    }

    public function updateMenuPhoto(Request $r, int $id)
    {
        $menu = DB::table('cj_menus')->find($id);
        if (!$menu) {
            return back()->with('msg', 'Menu tidak ditemukan.');
        }

        if ($r->boolean('remove_photo')) {
            $this->deleteLocalMenuPhoto($menu->image_url);
            DB::table('cj_menus')->where('id', $id)->update(['image_url' => null, 'updated_at' => now()]);
            return back()->with('msg', 'Foto menu "' . $menu->name . '" dihapus.');
        }

        $r->validate([
            'image_url' => 'nullable|string|max:500',
            'image_file' => 'nullable|image|max:2048',
        ]);

        if (!$r->hasFile('image_file') && !$r->filled('image_url')) {
            return back()->with('msg', 'Pilih file foto atau isi URL foto terlebih dahulu.');
        }

        $imageUrl = $this->resolveMenuPhoto($r, $menu->image_url);
        DB::table('cj_menus')->where('id', $id)->update(['image_url' => $imageUrl, 'updated_at' => now()]);

        return back()->with('msg', 'Foto menu "' . $menu->name . '" berhasil diperbarui.');
    }

    private function resolveMenuPhoto(Request $r, ?string $currentUrl = null): ?string
    {
        if ($r->hasFile('image_file')) {
            $this->deleteLocalMenuPhoto($currentUrl);
            $path = $r->file('image_file')->store('menus', 'public');
            return '/storage/' . $path;
        }

        $url = trim((string) $r->input('image_url', ''));
        return $url !== '' ? $url : $currentUrl;
    }

    private function deleteLocalMenuPhoto(?string $url): void
    {
        if ($url && str_starts_with($url, '/storage/menus/')) {
            Storage::disk('public')->delete(substr($url, strlen('/storage/')));
        }
    }

    public function storeSuggestedMenu(Request $r, Agent $agent)
    {
        $raw = $r->validate(['recipe_json' => 'required|string|max:20000'])['recipe_json'];
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return back()->with('msg', 'Data resep rekomendasi tidak valid.');
        }

        $res = $agent->saveSuggestedMenu($data);
        if (isset($res['error'])) {
            return back()->with('msg', $res['error']);
        }

        return back()->with('msg', 'Menu "' . $res['name'] . '" berhasil ditambahkan.');
    }

    public function importRecipes(Request $r)
    {
        $r->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:20480',
            'category' => 'nullable|string|max:30',
        ]);

        $file = $r->file('csv_file');
        $cat = trim((string) $r->input('category', ''))
            ?: RecipeImporter::detectCategory($file->getClientOriginalName());

        try {
            $count = RecipeImporter::importCsv($file->getRealPath(), $cat);
        } catch (\Throwable $e) {
            return back()->with('msg', 'Gagal impor CSV: ' . $e->getMessage());
        }

        return back()->with('msg', "Berhasil mengimpor {$count} resep kategori \"{$cat}\" ke database referensi.");
    }

    public function searchRecipeReferences(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $cat = trim((string) $r->query('category', ''));

        $query = DB::table('cj_recipe_references');
        if ($cat !== '') {
            $query->where('category', $cat);
        }
        if ($q !== '') {
            $words = array_values(array_filter(preg_split('/\s+/u', mb_strtolower($q)) ?: [], fn ($w) => mb_strlen($w) >= 2));
            foreach ($words as $w) {
                $like = '%' . $w . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->whereRaw('LOWER(title) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(ingredients) LIKE ?', [$like]);
                });
            }
        }

        $rows = $query->orderByDesc('loves')->limit(12)->get(['id', 'category', 'title', 'ingredients', 'steps', 'loves', 'url']);
        return response()->json(['recipes' => $rows]);
    }

    public function storeAlternative(Request $r)
    {
        $d = $r->validate([
            'ingredient_id' => 'required|integer|exists:cj_ingredients,id',
            'substitute_id' => 'required|integer|different:ingredient_id|exists:cj_ingredients,id',
        ]);

        $exists = DB::table('cj_alternatives')->where([
            'ingredient_id' => $d['ingredient_id'],
            'substitute_id' => $d['substitute_id'],
        ])->exists();

        if ($exists) {
            return back()->with('msg', 'Pasangan bahan pengganti resmi tersebut sudah terdaftar.');
        }

        DB::table('cj_alternatives')->insert([
            'ingredient_id' => (int) $d['ingredient_id'],
            'substitute_id' => (int) $d['substitute_id'],
        ]);

        return back()->with('msg', 'Bahan pengganti resmi berhasil ditambahkan.');
    }

    public function deleteAlternative(int $id)
    {
        DB::table('cj_alternatives')->where('id', $id)->delete();
        return back()->with('msg', 'Bahan pengganti resmi berhasil dihapus.');
    }

    private function buildPriceHistoryCharts(): array
    {
        $rows = DB::table('cj_price_history as h')
            ->join('cj_ingredients as i', 'i.id', '=', 'h.ingredient_id')
            ->orderBy('h.id')
            ->get(['h.ingredient_id', 'i.name', 'i.brand', 'i.unit', 'h.old_price', 'h.new_price', 'h.created_at'])
            ->groupBy('ingredient_id');

        $charts = [];
        foreach ($rows as $ingId => $list) {
            $first = $list->first();
            $labels = ['Awal'];
            $values = [(float) $first->old_price];
            foreach ($list->take(-15) as $idx => $item) {
                $dt = $item->created_at ? substr((string) $item->created_at, 5, 11) : ('#' . ($idx + 1));
                $labels[] = $dt;
                $values[] = (float) $item->new_price;
            }
            $name = $first->name . ($first->brand ? " ({$first->brand})" : '');
            $charts[$ingId] = [
                'title' => "Tren Harga {$name} (per {$first->unit})",
                'type' => 'line',
                'labels' => $labels,
                'values' => $values,
                'unit' => 'Rp',
            ];
        }

        return $charts;
    }

    public function storeIngredient(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120',
            'brand' => 'nullable|string|max:80',
            'unit' => 'required|string|max:10',
            'unit_price' => 'required|numeric|gt:0|max:1000000',
            'waste_rate_percent' => 'nullable|numeric|min:0|max:90',
            'quality_score' => 'nullable|numeric|min:1|max:10',
        ]);

        $brand = trim((string) ($d['brand'] ?? ''));

        DB::table('cj_ingredients')->insert([
            'name' => trim($d['name']),
            'brand' => $brand !== '' ? $brand : null,
            'unit' => trim($d['unit']),
            'unit_price' => (float) $d['unit_price'],
            'waste_rate' => round(((float) ($d['waste_rate_percent'] ?? 0)) / 100, 4),
            'quality_score' => (float) ($d['quality_score'] ?? 7),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $label = $brand !== '' ? trim($d['name']) . " ({$brand})" : trim($d['name']);
        return back()->with('msg', "Bahan \"{$label}\" berhasil ditambahkan.");
    }

    public function updateIngredientBrand(Request $r, int $id)
    {
        $ing = DB::table('cj_ingredients')->find($id);
        if (!$ing) {
            return back()->with('msg', 'Bahan tidak ditemukan.');
        }

        $d = $r->validate([
            'brand' => 'nullable|string|max:80',
        ]);

        $brand = trim((string) ($d['brand'] ?? ''));
        DB::table('cj_ingredients')->where('id', $id)->update([
            'brand' => $brand !== '' ? $brand : null,
            'updated_at' => now(),
        ]);

        $info = $brand !== '' ? "diubah menjadi \"{$brand}\"" : 'dikosongkan (tanpa merek)';
        return back()->with('msg', "Merek {$ing->name} berhasil {$info}.");
    }

    public function chat(Request $r, Agent $agent)
    {
        $d = $r->validate([
            'message' => 'required|string|max:1000',
            'menu_id' => 'nullable|integer|exists:cj_menus,id',
            'local_action' => 'nullable|in:margin_chart,lowest_margin',
        ]);

        $history = session('cj_chat', []);
        $menuId = isset($d['menu_id']) ? (int) $d['menu_id'] : null;
        $menuName = $menuId ? DB::table('cj_menus')->where('id', $menuId)->value('name') : null;

        try {
            $reply = !empty($d['local_action'])
                ? ($agent->localShortcut($d['local_action']) ?? $agent->chat($d['message'], $history, $menuId))
                : $agent->chat($d['message'], $history, $menuId);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('msg', $this->formatAgentError($e, 'Chat gagal diproses'));
        }

        $this->persistChatTurn($r, $agent, $history, $d['message'], $reply, $menuId, $menuName);

        return back();
    }

    public function chatStream(Request $r, Agent $agent)
    {
        $d = $r->validate([
            'message' => 'required|string|max:1000',
            'menu_id' => 'nullable|integer|exists:cj_menus,id',
            'local_action' => 'nullable|in:margin_chart,lowest_margin',
        ]);

        $history = session('cj_chat', []);
        $menuId = isset($d['menu_id']) ? (int) $d['menu_id'] : null;
        $menuName = $menuId ? DB::table('cj_menus')->where('id', $menuId)->value('name') : null;

        return response()->stream(function () use ($r, $agent, $d, $history, $menuId, $menuName) {
            $send = function (string $event, array $payload) {
                echo "event: {$event}\n";
                echo 'data: ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n\n";
                if (ob_get_level() > 0) @ob_flush();
                @flush();
            };

            try {
                if (!empty($d['local_action']) && ($local = $agent->localShortcut($d['local_action'])) !== null) {
                    $reply = $local;
                    $send('chunk', ['text' => $reply]);
                } else {
                    $reply = $agent->streamChat($d['message'], $history, $menuId, function (string $delta) use ($send) {
                        $send('chunk', ['text' => $delta]);
                    });
                }

                $logId = $this->persistChatTurn($r, $agent, $history, $d['message'], $reply, $menuId, $menuName);
                $charts = $agent->lastCharts();
                $recipes = $agent->lastRecipes();
                $send('done', [
                    'log_id' => $logId,
                    'has_rich' => !empty($charts) || !empty($recipes),
                ]);
            } catch (\Throwable $e) {
                report($e);
                $send('error', ['message' => $this->formatAgentError($e, 'Chat gagal diproses')]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function persistChatTurn(
        Request $r,
        Agent $agent,
        array $history,
        string $message,
        string $reply,
        ?int $menuId,
        ?string $menuName
    ): int {
        $logId = DB::table('cj_chat_logs')->insertGetId([
            'user_id' => $r->user()?->id,
            'menu_id' => $menuId,
            'question' => $message,
            'context_snapshot' => $agent->lastContext(),
            'reply' => $reply,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $history[] = ['role' => 'user', 'text' => $message, 'menu_name' => $menuName];
        $history[] = [
            'role' => 'model',
            'text' => $reply,
            'log_id' => $logId,
            'feedback' => null,
            'charts' => $agent->lastCharts(),
            'recipes' => $agent->lastRecipes(),
        ];
        session([
            'cj_chat' => array_slice($history, -20),
            'cj_chat_menu_id' => $menuId,
        ]);
        session()->save();

        return $logId;
    }

    public function chatFeedback(Request $r, int $id)
    {
        $fb = $r->validate(['feedback' => 'required|in:up,down'])['feedback'];
        DB::table('cj_chat_logs')->where('id', $id)->update([
            'feedback' => $fb,
            'updated_at' => now(),
        ]);

        $history = session('cj_chat', []);
        foreach ($history as &$turn) {
            if (($turn['log_id'] ?? null) === $id) {
                $turn['feedback'] = $fb;
            }
        }
        unset($turn);
        session(['cj_chat' => $history]);

        return back()->with('msg', $fb === 'up' ? 'Terima kasih atas umpan balik positifnya.' : 'Umpan balik dicatat untuk perbaikan respons AI.');
    }

    public function clearChat()
    {
        session()->forget(['cj_chat', 'cj_chat_menu_id']);
        return back()->with('msg', 'Riwayat chat dibersihkan.');
    }

    public function storeCash(Request $r, Agent $agent)
    {
        if ($r->filled('opening_balance')) {
            $ob = $r->validate(['opening_balance' => 'required|numeric|min:0|max:1000000000']);
            session(['cj_opening_balance' => (float) $ob['opening_balance']]);
            if (!$r->filled('amount')) {
                return back()->with('msg', 'Saldo awal kas diperbarui.');
            }
        }

        $d = $r->validate([
            'tx_date' => 'required|date',
            'type' => 'required|in:in,out',
            'category' => 'required|in:penjualan,modal,pinjaman,belanja_bahan,gaji,operasional,cicilan,prive,lainnya',
            'amount' => 'required|numeric|gt:0|max:1000000000',
            'note' => 'nullable|string|max:255',
            'ingredient_id' => 'nullable|integer|exists:cj_ingredients,id',
            'new_unit_price' => 'nullable|numeric|gt:0|max:1000000',
        ]);

        $extraMsg = '';
        DB::transaction(function () use ($d, $agent, &$extraMsg) {
            DB::table('cj_cash_transactions')->insert([
                'tx_date' => $d['tx_date'],
                'type' => $d['type'],
                'category' => $d['category'],
                'amount' => (float) $d['amount'],
                'note' => trim((string) ($d['note'] ?? '')) ?: null,
                'status' => 'posted',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($d['type'] === 'out' && $d['category'] === 'belanja_bahan'
                && !empty($d['ingredient_id']) && !empty($d['new_unit_price'])) {
                $q = DB::table('cj_ingredients')->where('id', (int) $d['ingredient_id']);
                $old = (float) $q->value('unit_price');
                $new = (float) $d['new_unit_price'];
                if (abs($old - $new) > 0.001) {
                    DB::table('cj_price_history')->insert([
                        'ingredient_id' => (int) $d['ingredient_id'],
                        'old_price' => $old,
                        'new_price' => $new,
                        'created_at' => now(),
                    ]);
                    $q->update(['unit_price' => $new, 'updated_at' => now()]);
                    $low = collect($agent->menus())->filter(fn ($m) => $m['margin'] < $m['target'])->pluck('name')->all();
                    $extraMsg = ' Harga bahan ikut diperbarui.'
                        . ($low ? ' Peringatan margin di bawah target: ' . implode(', ', $low) . '.' : '');
                }
            }
        });

        return back()->with('msg', 'Transaksi kas berhasil dicatat.' . $extraMsg);
    }

    public function voidCash(int $id)
    {
        $tx = DB::table('cj_cash_transactions')->find($id);
        if (!$tx || ($tx->status ?? 'posted') === 'void') {
            return back()->with('msg', 'Transaksi kas sudah void atau tidak ditemukan.');
        }

        DB::table('cj_cash_transactions')->where('id', $id)->update([
            'status' => 'void',
            'updated_at' => now(),
        ]);

        return back()->with('msg', 'Transaksi kas ditandai void (tidak dihapus demi audit).');
    }

    public function storeSale(Request $r, Agent $agent)
    {
        $d = $r->validate([
            'sale_date' => 'required|date',
            'payment_method' => 'required|in:cash,qris,transfer',
            'discount' => 'nullable|numeric|min:0|max:100000000',
            'paid_amount' => 'nullable|numeric|min:0|max:1000000000',
            'note' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|integer|exists:cj_menus,id',
            'items.*.qty' => 'required|integer|min:1|max:10000',
        ]);

        $invoice = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

        $grandTotal = DB::transaction(function () use ($d, $agent, $invoice) {
            $merged = [];
            foreach ($d['items'] as $it) {
                $mid = (int) $it['menu_id'];
                $merged[$mid] = ($merged[$mid] ?? 0) + (int) $it['qty'];
            }

            $total = 0.0;
            $details = [];
            foreach ($merged as $mid => $qty) {
                $menu = DB::table('cj_menus')->find($mid);
                if (!$menu) continue;
                $unitPrice = (float) $menu->price;
                $unitCost = $agent->cost($mid);
                $sub = round($unitPrice * $qty, 2);
                $total += $sub;
                $details[] = [
                    'menu_id' => $mid,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'unit_cost' => $unitCost,
                    'subtotal' => $sub,
                ];
            }

            $discount = min($total, (float) ($d['discount'] ?? 0));
            $grand = round(max(0, $total - $discount), 2);
            $paid = $d['payment_method'] === 'cash'
                ? max($grand, (float) ($d['paid_amount'] ?? $grand))
                : $grand;
            $change = round(max(0, $paid - $grand), 2);

            $saleId = DB::table('cj_sales')->insertGetId([
                'invoice_number' => $invoice,
                'sale_date' => $d['sale_date'],
                'payment_method' => $d['payment_method'],
                'total' => $total,
                'discount' => $discount,
                'grand_total' => $grand,
                'paid_amount' => $paid,
                'change_amount' => $change,
                'status' => 'paid',
                'note' => trim((string) ($d['note'] ?? '')) ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($details as &$row) {
                $row['sale_id'] = $saleId;
            }
            unset($row);
            DB::table('cj_sale_details')->insert($details);

            DB::table('cj_cash_transactions')->insert([
                'tx_date' => $d['sale_date'],
                'type' => 'in',
                'category' => 'penjualan',
                'amount' => $grand,
                'note' => "Nota {$invoice} ({$d['payment_method']})",
                'status' => 'posted',
                'sale_id' => $saleId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $grand;
        });

        return back()->with('msg', "Penjualan {$invoice} (Rp" . number_format($grandTotal, 0, ',', '.') . ') tercatat dan otomatis masuk kas.');
    }

    public function voidSale(int $id)
    {
        $sale = DB::table('cj_sales')->find($id);
        if (!$sale || $sale->status === 'void') {
            return back()->with('msg', 'Nota sudah void atau tidak ditemukan.');
        }

        DB::transaction(function () use ($id) {
            DB::table('cj_sales')->where('id', $id)->update(['status' => 'void', 'updated_at' => now()]);
            DB::table('cj_cash_transactions')->where('sale_id', $id)->update(['status' => 'void', 'updated_at' => now()]);
        });

        return back()->with('msg', "Nota {$sale->invoice_number} dan kas terkait ditandai void.");
    }

    public function storeProfitTarget(Request $r)
    {
        $d = $r->validate([
            'period' => 'nullable|regex:/^\d{4}-\d{2}$/',
            'target_profit' => 'required|numeric|gt:0|max:1000000000',
        ]);
        $period = $d['period'] ?: date('Y-m');

        DB::table('cj_profit_targets')->updateOrInsert(
            ['period' => $period],
            ['target_profit' => (float) $d['target_profit'], 'updated_at' => now(), 'created_at' => now()]
        );

        return back()->with('msg', "Target laba periode {$period} disimpan: Rp" . number_format((float) $d['target_profit'], 0, ',', '.') . '.');
    }

    public function exportCsv(string $type, Agent $agent)
    {
        abort_unless(in_array($type, ['menus', 'cash'], true), 404);
        $filename = "cuanjujur-{$type}-" . date('Ymd') . '.csv';

        return response()->streamDownload(function () use ($type, $agent) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM untuk Excel
            if ($type === 'menus') {
                fputcsv($out, ['Menu', 'Harga Jual', 'HPP per Porsi', 'Kemasan', 'Margin (%)', 'Target (%)', 'Markup (%)', 'Harga Minimum', 'Titik Impas (porsi/bln)']);
                foreach ($agent->menus() as $m) {
                    fputcsv($out, [
                        $m['name'],
                        $m['price'],
                        $m['cost'],
                        $m['packaging'] ?? 0,
                        round($m['margin'] * 100, 1),
                        round($m['target'] * 100, 1),
                        round(($m['markup'] ?? 0) * 100, 1),
                        $m['min_price'] ?? '',
                        $m['break_even'] ?? '',
                    ]);
                }
            } else {
                fputcsv($out, ['Tanggal', 'Jenis', 'Kategori', 'Nominal', 'Status', 'Catatan']);
                foreach (DB::table('cj_cash_transactions')->orderByDesc('tx_date')->orderByDesc('id')->get() as $tx) {
                    fputcsv($out, [
                        $tx->tx_date,
                        $tx->type === 'in' ? 'Masuk' : 'Keluar',
                        $tx->category,
                        $tx->amount,
                        $tx->status ?? 'posted',
                        $tx->note ?? '',
                    ]);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function simulateIngredients(Request $r)
    {
        $d = $r->validate([
            'w_cost' => 'nullable|numeric|min:0|max:100',
            'w_quality' => 'nullable|numeric|min:0|max:100',
            'max_hpp' => 'nullable|numeric|gt:0',
            'min_quality' => 'nullable|numeric|min:1|max:10',
            'extra_batch_cost' => 'nullable|numeric|min:0',
            'batch_portions' => 'nullable|integer|min:1|max:10000',
            'slots' => 'required|array|min:1',
            'slots.*.name' => 'required|string|max:80',
            'slots.*.weight' => 'nullable|numeric|gt:0|max:100',
            'slots.*.options' => 'required|array|min:1',
            'slots.*.options.*.label' => 'required|string|max:80',
            'slots.*.options.*.qty' => 'required|numeric|gt:0',
            'slots.*.options.*.unit_price' => 'required|numeric|gt:0',
            'slots.*.options.*.waste_rate_percent' => 'nullable|numeric|min:0|max:90',
            'slots.*.options.*.quality' => 'required|numeric|min:1|max:10',
        ]);

        $slots = [];
        foreach ($d['slots'] as $s) {
            $opts = [];
            foreach ($s['options'] as $o) {
                $opts[] = [
                    'label' => $o['label'],
                    'qty' => (float) $o['qty'],
                    'unit_price' => (float) $o['unit_price'],
                    'waste_rate' => ((float) ($o['waste_rate_percent'] ?? 0)) / 100,
                    'quality' => (float) $o['quality'],
                ];
            }
            $slots[] = [
                'name' => $s['name'],
                'weight' => (float) ($s['weight'] ?? 1),
                'options' => $opts,
            ];
        }

        $results = BusinessCalculator::simulateIngredients(
            $slots,
            (float) ($d['w_cost'] ?? 50),
            (float) ($d['w_quality'] ?? 50),
            isset($d['max_hpp']) ? (float) $d['max_hpp'] : null,
            isset($d['min_quality']) ? (float) $d['min_quality'] : null,
            (float) ($d['extra_batch_cost'] ?? 0),
            (int) ($d['batch_portions'] ?? 1)
        );

        return back()
            ->with('cj_sim_results', $results)
            ->with('cj_sim_slots', $slots)
            ->with('cj_sim_menu_id', $r->input('sim_menu_id'))
            ->with('msg', 'Simulasi selesai: ' . count($results) . ' kombinasi dihitung.');
    }

    public function simulateWithAi(Request $r, Agent $agent)
    {
        $d = $r->validate([
            'menu_id' => 'required|integer|exists:cj_menus,id',
            'prompt' => 'nullable|string|max:500',
            'w_cost' => 'nullable|numeric|min:0|max:100',
            'w_quality' => 'nullable|numeric|min:0|max:100',
            'max_hpp' => 'nullable|numeric|gt:0',
            'min_quality' => 'nullable|numeric|min:1|max:10',
        ]);

        $prompt = trim((string) ($d['prompt'] ?? ''))
            ?: 'Carikan merek bahan alternatif yang lebih murah tapi tetap punya rating kualitas bagus (>= 7/10) untuk menu ini, lalu hitung simulasinya.';

        try {
            $sim = $agent->suggestBrandAlternatives(
                (int) $d['menu_id'],
                $prompt,
                (float) ($d['w_cost'] ?? 50),
                (float) ($d['w_quality'] ?? 50),
                isset($d['max_hpp']) ? (float) $d['max_hpp'] : null,
                isset($d['min_quality']) ? (float) $d['min_quality'] : null
            );
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('msg', $this->formatAgentError($e, 'Simulasi AI gagal'));
        }

        return back()
            ->with('cj_sim_results', $sim['results'])
            ->with('cj_sim_slots', $sim['slots'])
            ->with('cj_sim_menu_id', (int) $d['menu_id'])
            ->with('cj_sim_ai_note', $sim['note'])
            ->with('msg', 'AI menemukan opsi merek dan menghitung ' . count($sim['results']) . ' kombinasi.');
    }

    public function storeBundle(Request $r, Agent $agent)
    {
        $d = $r->validate([
            'menu_a_id' => 'required|integer|exists:cj_menus,id',
            'menu_b_id' => 'required|integer|different:menu_a_id|exists:cj_menus,id',
            'min_margin_percent' => 'nullable|numeric|min:1|max:90',
            'desired_discount_percent' => 'nullable|numeric|min:0|max:80',
            'shared_orders' => 'nullable|integer|min:0|max:100000',
        ]);

        $menuA = DB::table('cj_menus')->find((int) $d['menu_a_id']);
        $menuB = DB::table('cj_menus')->find((int) $d['menu_b_id']);
        $hppA = $agent->cost($menuA->id);
        $hppB = $agent->cost($menuB->id);
        $minMargin = round(((float) ($d['min_margin_percent'] ?? 30)) / 100, 2);
        $desiredDiscount = round(((float) ($d['desired_discount_percent'] ?? 10)) / 100, 4);

        $calc = BusinessCalculator::calculateBundle(
            $menuA->price,
            $hppA,
            $menuB->price,
            $hppB,
            $minMargin,
            $desiredDiscount,
            (int) ($d['shared_orders'] ?? 0)
        );

        if (!$calc['safe']) {
            return back()->with('msg', 'Bundle tidak aman: tidak ada ruang diskon untuk mencapai margin minimum.');
        }

        DB::table('cj_bundles')->insert([
            'menu_a_id' => $menuA->id,
            'menu_b_id' => $menuB->id,
            'min_margin' => $minMargin,
            'desired_discount' => $calc['applied_discount'],
            'bundle_price' => $calc['bundle_price'],
            'bundle_hpp' => $calc['bundle_hpp'],
            'margin' => $calc['bundle_margin'],
            'shared_orders' => (int) ($d['shared_orders'] ?? 0),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('msg', "Bundle {$menuA->name} + {$menuB->name} disimpan (Rp" . number_format($calc['bundle_price'], 0, ',', '.') . ').');
    }

    public function updatePrice(Request $r, Agent $agent)
    {
        $d = $r->validate([
            'ingredient_id' => 'required|exists:cj_ingredients,id',
            'unit_price' => 'required|numeric|gt:0|max:1000000',
            'goal' => 'nullable|string|max:300',
        ]);
        DB::transaction(function () use ($d) {
            $q = DB::table('cj_ingredients')->where('id', $d['ingredient_id']);
            DB::table('cj_price_history')->insert(['ingredient_id' => $d['ingredient_id'],
                'old_price' => $q->value('unit_price'), 'new_price' => $d['unit_price'], 'created_at' => now()]);
            $q->update(['unit_price' => $d['unit_price']]);
        });
        try {
            $msg = $agent->run($d['goal'] ?? 'Harga bahan berubah. Jaga semua menu tetap mencapai target margin.');
        } catch (\Throwable $e) {
            report($e);
            $msg = $this->formatAgentError($e, 'Harga tersimpan, tetapi agen gagal dijalankan');
        }
        return back()->with('msg', $msg);
    }

    private function formatAgentError(\Throwable $e, string $prefix): string
    {
        if ($e instanceof ConnectionException) {
            return "{$prefix}: koneksi ke server Gemini timeout. Periksa internet lalu coba lagi.";
        }
        if ($e instanceof RequestException) {
            return match ($e->response->status()) {
                401, 403 => "{$prefix}: GEMINI_API_KEY ditolak atau tidak memiliki akses.",
                429 => "{$prefix}: batas kuota permintaan Gemini tercapai (429). Coba lagi sebentar lagi.",
                503 => "{$prefix}: server model Gemini sedang penuh (503). Coba lagi beberapa saat.",
                default => "{$prefix}: server Gemini mengembalikan status {$e->response->status()}.",
            };
        }
        return "{$prefix}: {$e->getMessage()}";
    }

    public function decide(Request $r, int $id, Agent $agent)
    {
        $action = $r->validate(['action' => 'required|in:approve,reject'])['action'];
        $msg = DB::transaction(function () use ($id, $action, $agent) {
            $p = DB::table('cj_proposals')->where('id', $id)->lockForUpdate()->first();
            if (!$p || $p->status !== 'pending') return 'Usulan sudah diproses.';
            $set = fn ($s) => DB::table('cj_proposals')->where('id', $id)->update(['status' => $s, 'updated_at' => now()]);
            if ($action === 'reject') { $set('rejected'); return 'Usulan ditolak.'; }
            if (abs($agent->cost($p->menu_id) - $p->cost_snapshot) > 0.01) {
                $set('stale'); return 'Biaya sudah berubah. Minta usulan baru.';
            }
            $data = json_decode($p->payload, true);
            if ($p->type === 'price') {
                DB::table('cj_menus')->where('id', $p->menu_id)->update(['price' => $data['new_price']]);
            } else {
                DB::table('cj_recipe_items')->where(['menu_id' => $p->menu_id, 'ingredient_id' => $data['from']])
                    ->update(['ingredient_id' => $data['to']]);
            }
            $set('approved');
            return 'Perubahan diterapkan.';
        });
        return back()->with('msg', $msg);
    }
}
