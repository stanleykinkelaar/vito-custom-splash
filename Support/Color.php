<?php

declare(strict_types=1);

namespace App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support;

final class Color
{
    /**
     * Black or white, whichever reads better on the given color (WCAG relative luminance).
     */
    public static function readableOn(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        $channels = array_map(function (string $pair): float {
            $c = hexdec($pair) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split($hex, 2));

        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        // Contrast with white is (1.05) / (L + 0.05), with black (L + 0.05) / 0.05; they are equal at L ≈ 0.179.
        return $luminance > 0.179 ? '#111111' : '#FFFFFF';
    }
}
