<?php

use App\Plugins\RegisterCommand;
use App\Plugins\RegisterNavigationItem;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Actions\Deploy;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Commands\DeploySplash;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Plugin;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Exceptions;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $features = config('server.features') ?? [];
    Arr::forget($features, Plugin::FEATURE);
    config(['server.features' => $features]);
    config(['plugins.commands' => []]);

    Exceptions::fake();
});

test('booting twice registers the feature, its actions and the command once', function () {
    (new Plugin)->boot();
    (new Plugin)->boot();

    Exceptions::assertNothingReported();

    $feature = config('server.features.'.Plugin::FEATURE);

    expect($feature['label'])->toBe('Splash page')
        ->and(array_keys($feature['actions']))->toBe(['deploy'])
        ->and($feature['actions']['deploy']['handler'])->toBe(Deploy::class)
        ->and(RegisterCommand::get())->toBe([DeploySplash::class]);
});

test('boot adds missing actions when the cached config only has the feature', function () {
    config(['server.features.'.Plugin::FEATURE => [
        'label' => 'Splash page',
        'description' => 'The page this server shows for hostnames that no site serves',
    ]]);

    (new Plugin)->boot();

    Exceptions::assertNothingReported();

    expect(array_keys(config('server.features.'.Plugin::FEATURE.'.actions')))->toBe(['deploy']);
});

test('the core splash view resolves to the plugin override', function () {
    (new Plugin)->boot();

    $path = view()->getFinder()->find('ssh.services.webserver.vito-splash');

    expect(realpath($path))->toBe(realpath(dirname(__DIR__).'/views/ssh/services/webserver/vito-splash.blade.php'));
});

test('boot drops the customize dialog a config cached by an older version still has', function () {
    config(['server.features.'.Plugin::FEATURE => [
        'label' => 'Splash page',
        'description' => '',
        'actions' => [
            'customize' => ['label' => 'Customize', 'handler' => 'App\\Gone\\Customize', 'form' => []],
            'deploy' => ['label' => 'Deploy', 'handler' => Deploy::class, 'form' => []],
        ],
    ]]);

    (new Plugin)->boot();

    Exceptions::assertNothingReported();
    expect(array_keys(config('server.features.'.Plugin::FEATURE.'.actions')))->toBe(['deploy']);
});

test('boot adds the page to the main menu, once', function () {
    config(['plugins.navigation_items' => []]);

    (new Plugin)->boot();
    (new Plugin)->boot();

    Exceptions::assertNothingReported();
    expect(collect(config('plugins.navigation_items'))->map(fn (array $item) => [$item['location'], $item['url']])->all())
        ->toBe(['custom-splash' => ['main', '/splash-page']]);
})->skip(! class_exists(RegisterNavigationItem::class), 'Menu items need Vito 4.4.0');
