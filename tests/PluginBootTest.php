<?php

use App\Plugins\RegisterCommand;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Actions\Customize;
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
        ->and(array_keys($feature['actions']))->toBe(['customize', 'deploy'])
        ->and($feature['actions']['customize']['handler'])->toBe(Customize::class)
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

    expect(array_keys(config('server.features.'.Plugin::FEATURE.'.actions')))->toBe(['customize', 'deploy']);
});

test('the core splash view resolves to the plugin override', function () {
    (new Plugin)->boot();

    $path = view()->getFinder()->find('ssh.services.webserver.vito-splash');

    expect(realpath($path))->toBe(realpath(dirname(__DIR__).'/views/ssh/services/webserver/vito-splash.blade.php'));
});
