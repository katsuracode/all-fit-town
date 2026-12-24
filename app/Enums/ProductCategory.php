<?php

namespace App\Enums;

enum ProductCategory: string
{
    case Tops = 'tops';
    case Bottoms = 'bottoms';
    case Outer = 'outer';
    case Inner = 'inner';
    case Goods = 'goods';

    public function label(): string
    {
        return match ($this) {
            self::Tops => 'トップス',
            self::Bottoms => 'ボトムズ',
            self::Outer => 'アウター',
            self::Inner => 'インナー',
            self::Goods => 'グッズ',
        };
    }
}
