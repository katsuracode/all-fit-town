<?php

namespace App\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case BrandManager = 'brand_manager';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => '一般会員',
            self::BrandManager => 'ブランド担当者',
            self::Admin => '運営管理者',
        };
    }
}
