<?php

declare(strict_types=1);

namespace App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support;

use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Plugin;

/**
 * Builds the HTML that goes to /var/www/vito-splash/index.html on a server.
 */
final class SplashPage
{
    /**
     * The saved page, or with arguments a preview of one that is not saved yet.
     *
     * @param  array<string, string|bool>|null  $settings
     */
    public static function render(?array $settings = null, ?string $html = null): string
    {
        $settings ??= Settings::all();

        if ($settings['page'] === Settings::PAGE_VITO) {
            return self::vitoPage();
        }

        // Custom HTML is written exactly as given: it is never compiled as a Blade template.
        if ($settings['page'] === Settings::PAGE_HTML && ($html ??= Settings::customHtml()) !== null) {
            return $html;
        }

        /** @var view-string $view */
        $view = Plugin::VIEWS.'::page';

        return view($view, ['settings' => $settings])->render();
    }

    /**
     * Vito's own splash page. The name `ssh.services.webserver.vito-splash` resolves to this
     * plugin's override, so the core file is rendered by its path.
     */
    public static function vitoPage(): string
    {
        return view()->file(resource_path('views/ssh/services/webserver/vito-splash.blade.php'))->render();
    }
}
