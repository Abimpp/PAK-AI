<?php

namespace App\Enums;

enum CashCategory: string
{
    case Penjualan = 'penjualan';
    case Modal = 'modal';
    case Pinjaman = 'pinjaman';
    case BelanjaBahan = 'belanja_bahan';
    case Gaji = 'gaji';
    case Operasional = 'operasional';
    case Cicilan = 'cicilan';
    case Prive = 'prive';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Penjualan => 'Penjualan',
            self::Modal => 'Modal Usaha',
            self::Pinjaman => 'Pinjaman',
            self::BelanjaBahan => 'Belanja Bahan Baku',
            self::Gaji => 'Gaji',
            self::Operasional => 'Operasional',
            self::Cicilan => 'Cicilan',
            self::Prive => 'Prive Pemilik',
            self::Lainnya => 'Lainnya',
        };
    }

    public function isRevenue(): bool
    {
        return $this === self::Penjualan;
    }

    public function isOperatingExpense(): bool
    {
        return in_array($this, [
            self::BelanjaBahan,
            self::Gaji,
            self::Operasional,
            self::Lainnya,
        ], true);
    }
}
