<?php

namespace App\Enums;

enum PromotionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Ended = 'ended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Approved => 'Aktif',
            self::Rejected => 'Ditolak',
            self::Ended => 'Berakhir',
        };
    }
}
