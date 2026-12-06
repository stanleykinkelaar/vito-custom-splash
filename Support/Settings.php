<?php

declare(strict_types=1);

namespace App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support;

use Illuminate\Support\Facades\File;

/**
 * The splash page settings. They are shared by every server and kept in Vito's storage folder,
 * outside the plugin folder, so updating or reinstalling the plugin keeps them.
 */
final class Settings
{
    public const PAGE_CUSTOM = 'Custom page';

    public const PAGE_VITO = 'Vito default page';

    /** Largest custom HTML page that is accepted, in bytes. */
    public const MAX_HTML_BYTES = 1_048_576;

    private const COLOR = '/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/';

    /** @var array<string, string|bool>|null */
    private static ?array $cache = null;

    /**
     * @return array<string, string|bool>
     */
    public static function defaults(): array
    {
        return [
            'page' => self::PAGE_CUSTOM,
            'brand' => '',
            'title' => 'Nothing here yet',
            'heading' => 'Nothing to see here yet.',
            'message' => 'This address points to one of our servers, but no website is connected to it yet. It may still be in the works, or the link may not be quite right.',
            'primary_label' => '',
            'primary_url' => '',
            'secondary_label' => '',
            'secondary_url' => '',
            'footer' => '',
            'accent_color' => '#0F766E',
            'background_color' => '#FAFAF7',
            'text_color' => '#111827',
            'show_hostname' => true,
            'dark_mode' => true,
        ];
    }

    /**
     * Validation rules for the Customize form, keyed like the settings.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'page' => ['required', 'in:'.self::PAGE_CUSTOM.','.self::PAGE_VITO],
            'brand' => ['nullable', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:120'],
            'heading' => ['nullable', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:1000'],
            'primary_label' => ['nullable', 'string', 'max:60', 'required_with:primary_url'],
            'primary_url' => ['nullable', 'url:http,https', 'max:500'],
            'secondary_label' => ['nullable', 'string', 'max:60', 'required_with:secondary_url'],
            'secondary_url' => ['nullable', 'url:http,https', 'max:500'],
            'footer' => ['nullable', 'string', 'max:200'],
            'accent_color' => ['required', 'regex:'.self::COLOR],
            'background_color' => ['required', 'regex:'.self::COLOR],
            'text_color' => ['required', 'regex:'.self::COLOR],
            'show_hostname' => ['boolean'],
            'dark_mode' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string|bool>
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $stored = [];
        if (File::exists(self::settingsPath())) {
            $decoded = json_decode((string) File::get(self::settingsPath()), true);
            $stored = is_array($decoded) ? $decoded : [];
        }

        $settings = self::defaults();
        foreach ($settings as $key => $default) {
            if (! array_key_exists($key, $stored)) {
                continue;
            }
            $settings[$key] = is_bool($default) ? (bool) $stored[$key] : (string) $stored[$key];
        }

        // A hand-edited file must never put anything but a color into the page's CSS.
        foreach (['accent_color', 'background_color', 'text_color'] as $key) {
            if (! preg_match(self::COLOR, (string) $settings[$key])) {
                $settings[$key] = self::defaults()[$key];
            }
        }

        return self::$cache = $settings;
    }

    public static function get(string $key): string|bool
    {
        return self::all()[$key];
    }

    /**
     * @param  array<string, mixed>  $values  validated values; unknown keys are ignored
     */
    public static function save(array $values): void
    {
        $settings = self::all();
        foreach ($settings as $key => $current) {
            if (array_key_exists($key, $values)) {
                $settings[$key] = is_bool($current) ? (bool) $values[$key] : (string) ($values[$key] ?? '');
            }
        }

        File::ensureDirectoryExists(self::directory());
        File::put(self::settingsPath(), json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        self::$cache = null;
    }

    public static function customHtml(): ?string
    {
        if (! File::exists(self::htmlPath())) {
            return null;
        }

        $html = (string) File::get(self::htmlPath());

        return trim($html) === '' ? null : $html;
    }

    public static function customHtmlSize(): int
    {
        return File::exists(self::htmlPath()) ? (int) File::size(self::htmlPath()) : 0;
    }

    public static function saveCustomHtml(string $html): void
    {
        File::ensureDirectoryExists(self::directory());
        File::put(self::htmlPath(), $html);
    }

    public static function removeCustomHtml(): void
    {
        File::delete(self::htmlPath());
    }

    public static function directory(): string
    {
        return storage_path('app/vito-custom-splash');
    }

    public static function settingsPath(): string
    {
        return self::directory().'/settings.json';
    }

    public static function htmlPath(): string
    {
        return self::directory().'/custom.html';
    }

    /** Forgets the settings read in this process, so the next read comes from disk. */
    public static function flush(): void
    {
        self::$cache = null;
    }
}
