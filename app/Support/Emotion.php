<?php

namespace App\Support;

class Emotion
{
    /**
     * Metadata tampilan untuk 7 kelas emosi FER2013.
     */
    public const MAP = [
        'angry' => [
            'label' => 'Marah',
            'emoji' => '😠',
            'color' => '#fb7185',
        ],
        'disgust' => [
            'label' => 'Jijik',
            'emoji' => '🤢',
            'color' => '#a3e635',
        ],
        'fear' => [
            'label' => 'Takut',
            'emoji' => '😨',
            'color' => '#c084fc',
        ],
        'happy' => [
            'label' => 'Senang',
            'emoji' => '😄',
            'color' => '#fbbf24',
        ],
        'neutral' => [
            'label' => 'Netral',
            'emoji' => '😐',
            'color' => '#94a3b8',
        ],
        'sad' => [
            'label' => 'Sedih',
            'emoji' => '😢',
            'color' => '#60a5fa',
        ],
        'surprise' => [
            'label' => 'Terkejut',
            'emoji' => '😲',
            'color' => '#22d3ee',
        ],
    ];

    public static function get(?string $class): array
    {
        return self::MAP[$class] ?? [
            'label' => ucfirst((string) $class),
            'emoji' => '🙂',
            'color' => '#94a3b8',
        ];
    }

    public static function label(?string $class): string
    {
        return self::get($class)['label'];
    }

    public static function emoji(?string $class): string
    {
        return self::get($class)['emoji'];
    }

    public static function color(?string $class): string
    {
        return self::get($class)['color'];
    }

    public static function classes(): array
    {
        return array_keys(self::MAP);
    }
}
