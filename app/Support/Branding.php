<?php

namespace App\Support;

use App\Models\Restaurant;

/** Colours, names and images that make each restaurant look like itself. */
class Branding
{
    public const PLATFORM_NAME = 'Selera';

    /** Selera red (selera-600 in resources/css/app.css), used until a restaurant picks its own. */
    public const DEFAULT_COLOR = '#bd0100';

    /** Selera icon, used for platform pages and restaurants without their own favicon. Relative to public/. */
    public const DEFAULT_FAVICON = 'images/selera-icon.svg';

    public const MIN_CONTRAST = 4.5;

    public const HEX_PATTERN = '/^#[0-9a-fA-F]{6}$/';

    /**
     * The default follows the platform's own selera scale (app.css), shifted so
     * that selera-600 lands on shade 700, the shade buttons use.
     */
    private const DEFAULT_PALETTE = [
        50 => '#fdecec', 100 => '#f8d7d6', 200 => '#f3b3b2', 300 => '#f08a87',
        400 => '#e5625f', 500 => '#d63a38', 600 => '#c41a1a', 700 => '#bd0100',
        800 => '#9a0100', 900 => '#7d0100', 950 => '#550000',
    ];

    /** shade => [colour mixed in, how much of it]. The chosen colour is shade 700. */
    private const MIXES = [
        50 => [255, 0.95], 100 => [255, 0.90], 200 => [255, 0.75], 300 => [255, 0.58],
        400 => [255, 0.38], 500 => [255, 0.20], 600 => [255, 0.10], 700 => [0, 0.0],
        800 => [0, 0.18], 900 => [0, 0.34], 950 => [0, 0.55],
    ];

    /**
     * The 50–950 scale for a primary colour. Anything that is not a plain hex
     * colour falls back to the default, since the result is printed into CSS.
     *
     * @return array<int, string>
     */
    public static function palette(?string $color): array
    {
        $color = strtolower((string) $color);

        if (! preg_match(self::HEX_PATTERN, $color) || $color === self::DEFAULT_COLOR) {
            return self::DEFAULT_PALETTE;
        }

        $channels = self::channels($color);

        return array_map(function (array $mix) use ($channels) {
            [$target, $amount] = $mix;

            return sprintf('#%02x%02x%02x', ...array_map(
                fn (int $channel) => (int) round($channel + ($target - $channel) * $amount),
                $channels
            ));
        }, self::MIXES);
    }

    /** WCAG contrast ratio of white text on the given hex colour (1 – 21). */
    public static function contrastWithWhite(string $color): float
    {
        [$red, $green, $blue] = array_map(function (int $channel) {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, self::channels($color));

        return 1.05 / (0.2126 * $red + 0.7152 * $green + 0.0722 * $blue + 0.05);
    }

    /** What the frontend needs; with no restaurant this is the platform default. */
    public static function for(?Restaurant $restaurant): array
    {
        $color = $restaurant?->primary_color ?: self::DEFAULT_COLOR;

        return [
            'name' => $restaurant?->name,
            'primary_color' => $color,
            'colors' => self::palette($color),
            'logo_url' => $restaurant?->logo_path ? asset($restaurant->logo_path) : null,
            'favicon_url' => asset(self::faviconPath($restaurant)),
        ];
    }

    /** Own favicon first, then the restaurant's logo, then the Selera icon. Relative to public/. */
    public static function faviconPath(?Restaurant $restaurant): string
    {
        return $restaurant?->favicon_path ?: $restaurant?->logo_path ?: self::DEFAULT_FAVICON;
    }

    /** Name used in the browser tab for customer-facing pages. */
    public static function title(?Restaurant $restaurant): string
    {
        return $restaurant?->meta_title ?: $restaurant?->name ?: self::PLATFORM_NAME;
    }

    /** @return array{int, int, int} */
    private static function channels(string $color): array
    {
        return array_map('hexdec', str_split(ltrim($color, '#'), 2));
    }
}
