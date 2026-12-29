<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\AuthLoginRequest;
use App\Http\Requests\Api\V1\AuthRegisterRequest;
use App\Http\Requests\Api\V1\UpdatePasswordRequest;
use App\Http\Requests\Api\V1\UpdateProfileRequest;
use App\Http\Resources\Api\V1\RestaurantResource;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\Restaurant;
use App\Models\User;
use App\Support\ActiveRestaurantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends ApiController
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
    ) {}

    public function login(AuthLoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $email = strtolower(trim($credentials['email']));

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($credentials['password'], (string) $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        $deviceName = trim((string) ($credentials['device_name'] ?? '')) ?: 'flutter-mobile';
        $token = $user->createToken($deviceName)->plainTextToken;
        $restaurant = $this->restaurantContext->resolve($user);

        return $this->ok([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => (new UserResource($user))->resolve($request),
            'restaurant' => $restaurant ? (new RestaurantResource($restaurant))->resolve($request) : null,
        ], 'Login berhasil.');
    }

    public function register(AuthRegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        [$user, $restaurant] = DB::transaction(function () use ($data): array {
            $owner = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
            ]);

            $restaurant = Restaurant::create([
                'owner_id' => $owner->id,
                'name' => trim((string) ($data['restaurant_name'] ?? '')) ?: 'Restoran '.trim($data['name']),
                'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
                'address' => trim((string) ($data['address'] ?? '')) ?: null,
                'opening_cash_balance' => 0,
            ]);

            return [$owner, $restaurant];
        });

        $deviceName = trim((string) ($data['device_name'] ?? '')) ?: 'flutter-mobile';
        $token = $user->createToken($deviceName)->plainTextToken;

        return $this->created([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => (new UserResource($user))->resolve($request),
            'restaurant' => (new RestaurantResource($restaurant))->resolve($request),
        ], 'Registrasi berhasil.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->ok(null, 'Logout berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $restaurant = $this->restaurantContext->resolve($user);

        return $this->ok([
            'user' => (new UserResource($user))->resolve($request),
            'restaurant' => $restaurant ? (new RestaurantResource($restaurant))->resolve($request) : null,
        ], 'Profil akun berhasil dimuat.');
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->update([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
        ]);

        return $this->ok(new UserResource($user->refresh()), 'Profil akun pemilik berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (! Hash::check($data['current_password'], (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        $user->update(['password' => $data['password']]);

        return $this->ok(null, 'Kata sandi akun berhasil diperbarui.');
    }
}
