<?php

namespace App\Http\Controllers;

use App\Enums\PaymentGatewayEnvironment;
use App\Enums\QrisMode;
use App\Http\Requests\UpdatePaymentSettingsRequest;
use App\Services\Payment\PaymentGatewayManager;
use App\Services\Payment\PaymentSettingsService;
use App\Services\Payment\QrisPayloadService;
use App\Support\ActiveRestaurantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class SettingsController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public PaymentGatewayManager $gatewayManager,
        public PaymentSettingsService $paymentSettingsService,
        public QrisPayloadService $qrisPayload,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $restaurant = $this->restaurantContext->resolveOrFail($user);

        return view('settings.index', [
            'user' => $user,
            'restaurant' => $restaurant,
            'paymentSettings' => $this->gatewayManager->resolveSummaryForUi($restaurant),
            'qrisModes' => QrisMode::cases(),
            'gatewayEnvironments' => PaymentGatewayEnvironment::cases(),
        ]);
    }

    public function updatePayment(UpdatePaymentSettingsRequest $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $this->paymentSettingsService->save(
            $restaurant,
            $request->validated(),
            $request->file('qris_image'),
        );

        return redirect()
            ->route('settings.index')
            ->with('status', 'Pengaturan pembayaran QRIS berhasil diperbarui.');
    }

    public function testPaymentGateway(Request $request): JsonResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $envRaw = (string) $request->input('payment_gateway_environment', '');
        $env = PaymentGatewayEnvironment::tryFrom($envRaw);
        $draftServerKey = trim((string) $request->input('midtrans_server_key', '')) ?: null;
        $draftClientKey = trim((string) $request->input('midtrans_client_key', '')) ?: null;

        $result = $this->paymentSettingsService->testConnection(
            $restaurant,
            $env,
            $draftServerKey,
            $draftClientKey,
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function validateQrisPayload(Request $request): JsonResponse
    {
        $raw = (string) $request->input('payload', '');

        try {
            $info = $this->qrisPayload->validateStaticPayload($raw);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Payload QRIS valid dan siap dikonversi otomatis menjadi QRIS dinamis.',
            'data' => $info,
        ]);
    }

    public function updateRestaurant(Request $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'opening_cash_balance' => ['required', 'numeric', 'min:0'],
        ], [
            'name.required' => 'Nama restoran wajib diisi.',
            'opening_cash_balance.required' => 'Saldo awal kas wajib diisi.',
            'opening_cash_balance.min' => 'Saldo awal kas tidak boleh bernilai negatif.',
        ]);

        $restaurant->update([
            'name' => trim($validated['name']),
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'address' => trim((string) ($validated['address'] ?? '')) ?: null,
            'opening_cash_balance' => round((float) $validated['opening_cash_balance'], 2),
        ]);

        return redirect()
            ->route('settings.index')
            ->with('status', 'Profil restoran dan saldo awal kas berhasil diperbarui.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'owner_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'owner_name.required' => 'Nama pemilik wajib diisi.',
            'email.unique' => 'Email ini sudah digunakan akun lain.',
        ]);

        $user->update([
            'name' => trim($validated['owner_name']),
            'email' => strtolower(trim($validated['email'])),
        ]);

        return redirect()
            ->route('settings.index')
            ->with('status', 'Profil akun pemilik berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (! Hash::check($validated['current_password'], (string) $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }

        $user->update(['password' => $validated['password']]);

        return redirect()
            ->route('settings.index')
            ->with('status', 'Kata sandi akun berhasil diperbarui.');
    }
}
