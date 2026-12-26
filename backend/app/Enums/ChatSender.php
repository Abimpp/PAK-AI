<?php

namespace App\Enums;

enum ChatSender: string
{
    case User = 'user';
    case Ai = 'ai';

    public function label(): string
    {
        return match ($this) {
            self::User => 'Pemilik',
            self::Ai => 'Asisten AI',
        };
    }
}
