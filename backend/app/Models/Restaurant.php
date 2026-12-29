<?php

namespace App\Models;

use App\Enums\PaymentGatewayEnvironment;
use App\Enums\PaymentGatewayProvider;
use App\Enums\QrisMode;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'owner_id',
    'name',
    'address',
    'phone',
    'opening_cash_balance',
    'qris_mode',
    'qris_static_payload',
    'qris_image_path',
    'payment_gateway_provider',
    'payment_gateway_environment',
    'payment_gateway_credentials',
])]
#[Hidden(['payment_gateway_credentials'])]
class Restaurant extends Model
{
    use HasFactory, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'qris_mode' => 'local',
        'payment_gateway_provider' => 'midtrans',
        'payment_gateway_environment' => 'sandbox',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_cash_balance' => 'decimal:2',
            'qris_mode' => QrisMode::class,
            'payment_gateway_provider' => PaymentGatewayProvider::class,
            'payment_gateway_environment' => PaymentGatewayEnvironment::class,
            'payment_gateway_credentials' => 'encrypted:array',
        ];
    }

    public function qrisImageUrl(): ?string
    {
        $path = trim((string) ($this->qris_image_path ?? ''));
        if ($path === '') {
            return null;
        }

        return '/storage/'.ltrim($path, '/');
    }

    /**
     * Safely decrypt per-restaurant gateway credentials without crashing on APP_KEY rotation.
     *
     * @return array<string, array{server_key?: string|null, client_key?: string|null}>
     */
    public function safeGatewayCredentials(): array
    {
        try {
            $raw = $this->getAttribute('payment_gateway_credentials');

            return is_array($raw) ? $raw : [];
        } catch (DecryptException) {
            return [];
        }
    }

    public function hasCustomGatewayCredentials(?PaymentGatewayEnvironment $environment = null): bool
    {
        $env = ($environment ?? $this->payment_gateway_environment ?? PaymentGatewayEnvironment::Sandbox)->value;
        $creds = $this->safeGatewayCredentials();
        $serverKey = trim((string) ($creds[$env]['server_key'] ?? ''));

        return $serverKey !== '';
    }

    public function maskedServerKey(?PaymentGatewayEnvironment $environment = null): ?string
    {
        $env = ($environment ?? $this->payment_gateway_environment ?? PaymentGatewayEnvironment::Sandbox)->value;
        $creds = $this->safeGatewayCredentials();
        $serverKey = trim((string) ($creds[$env]['server_key'] ?? ''));

        if ($serverKey === '') {
            return null;
        }

        $length = strlen($serverKey);
        if ($length <= 8) {
            return str_repeat('*', max(4, $length));
        }

        return substr($serverKey, 0, 6).'••••••'.substr($serverKey, -4);
    }

    public function activeQrisBadgeLabel(): string
    {
        $mode = $this->qris_mode ?? QrisMode::Local;
        if ($mode === QrisMode::Local) {
            return 'QRIS • Warung';
        }

        $provider = ($this->payment_gateway_provider ?? PaymentGatewayProvider::Midtrans)->label();
        $env = ($this->payment_gateway_environment ?? PaymentGatewayEnvironment::Sandbox) === PaymentGatewayEnvironment::Production
            ? 'Live'
            : 'Sandbox';

        return "QRIS • {$provider} {$env}";
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class);
    }

    public function profitTargets(): HasMany
    {
        return $this->hasMany(ProfitTarget::class);
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function cashTransactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }

    public function chatSessions(): HasMany
    {
        return $this->hasMany(ChatSession::class);
    }

    public function aiRecommendations(): HasMany
    {
        return $this->hasMany(AiRecommendation::class);
    }

    public function agentExecutionLogs(): HasMany
    {
        return $this->hasMany(AgentExecutionLog::class);
    }
}
