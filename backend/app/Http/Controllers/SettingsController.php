<?php

namespace App\Http\Controllers;

use App\Support\ActiveRestaurantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $restaurant = $this->restaurantContext->resolveOrFail($user);

        return view('settings.index', [
            'user' => $user,
            'restaurant' => $restaurant,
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
