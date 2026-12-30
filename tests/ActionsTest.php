<?php

use App\Facades\SSH;
use App\Models\Server;
use App\Plugins\RegisterViews;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Plugin;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Deployer;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Settings;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\SplashPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    File::deleteDirectory(Settings::directory());

    (new Plugin)->boot();
    foreach (RegisterViews::get() as $name => $path) {
        View::addNamespace($name, $path);
    }
});

afterEach(function () {
    File::deleteDirectory(Settings::directory());
});

function actionUrl(Server $server, string $action): string
{
    return route('server-features.action', ['server' => $server, 'feature' => Plugin::FEATURE, 'action' => $action]);
}

test('deploy writes the page to the server', function () {
    SSH::fake();

    $this->actingAs($this->user)
        ->post(actionUrl($this->server, 'deploy'))
        ->assertSessionHas('success', 'Splash page deployed.');

    SSH::assertExecutedContains('sudo mkdir -p /var/www/vito-splash');
    expect(Deployer::status($this->server->fresh(), SplashPage::render())['state'])->toBe('current')
        ->and(Deployer::status($this->server->fresh(), 'something newer')['state'])->toBe('older');
});

test('deploy reports a failing server', function () {
    SSH::fake()->execWillFail();

    $this->actingAs($this->user)
        ->post(actionUrl($this->server, 'deploy'))
        ->assertSessionHas('error');
});
