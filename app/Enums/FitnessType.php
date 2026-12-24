<?php

namespace App\Enums;

enum FitnessType: string
{
    case Training = 'training';
    case Running = 'running';
    case Yoga = 'yoga';
    case Hiit = 'hiit';
    case Combat = 'combat';

    public function label(): string
    {
        return match ($this) {

            self::Training => 'トレーニング',
            self::Running => 'ランニング',
            self::Yoga => 'ヨガ',
            self::Hiit => 'HIIT・クロスフィット・HYROX',
            self::Combat => '格闘技・武道',
        };
    }
}
