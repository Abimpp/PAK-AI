<?php

namespace App\Enums;

enum AgentExecutionStatus: string
{
    case Success = 'success';
    case Fallback = 'fallback';
    case Error = 'error';

    public function label(): string
    {
        return match ($this) {
            self::Success => 'Berhasil',
            self::Fallback => 'Mode Lokal',
            self::Error => 'Gagal',
        };
    }
}
