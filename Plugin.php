<?php

declare(strict_types=1);

namespace App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash;

use App\Plugins\AbstractPlugin;
use App\Plugins\RegisterCommand;
use App\Plugins\RegisterServerFeature;
use App\Plugins\RegisterServerFeatureAction;
use App\Plugins\RegisterViews;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Actions\Customize;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Actions\Deploy;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Commands\DeploySplash;
use Illuminate\View\FileViewFinder;
use Throwable;

class Plugin extends AbstractPlugin
{
    public const FEATURE = 'custom-splash';

    public const VIEWS = 'vito-custom-splash';

    protected string $name = 'Custom Splash';

    protected string $description = 'Replace the Vito splash page that servers show for unknown hostnames with your own page';

    /**
     * Vito writes the splash page from the non-namespaced view `ssh.services.webserver.vito-splash`
     * (on webserver install and when a component vhost is synced). Putting this plugin's views
     * folder first in the view finder makes that name resolve to the override in views/, so every
     * splash page Vito writes from now on is the custom one. Only the files in views/ are affected.
     *
     * Vito disables a plugin that throws during boot, so failures are reported instead. Registrations
     * live in config, which `php artisan optimize` caches, so each one is only added when missing:
     * the core registrars throw "already exists" otherwise.
     */
    public function boot(): void
    {
        try {
            $finder = app('view')->getFinder();
            if ($finder instanceof FileViewFinder) {
                $finder->prependLocation(__DIR__.'/views');
            }

            RegisterViews::make(self::VIEWS)
                ->path(__DIR__.'/views')
                ->register();

            if (config('server.features.'.self::FEATURE) === null) {
                RegisterServerFeature::make(self::FEATURE)
                    ->label('Splash page')
                    ->description('The page this server shows for hostnames that no site serves')
                    ->register();
            }

            $actions = config('server.features.'.self::FEATURE.'.actions') ?? [];

            if (! isset($actions['customize'])) {
                RegisterServerFeatureAction::make(self::FEATURE, 'customize')
                    ->label('Customize')
                    ->handler(Customize::class)
                    ->register();
            }

            if (! isset($actions['deploy'])) {
                RegisterServerFeatureAction::make(self::FEATURE, 'deploy')
                    ->label('Deploy')
                    ->handler(Deploy::class)
                    ->register();
            }

            if (! in_array(DeploySplash::class, RegisterCommand::get(), true)) {
                RegisterCommand::make(DeploySplash::class)->register();
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
