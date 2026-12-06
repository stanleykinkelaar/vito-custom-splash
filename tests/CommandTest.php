<?php

use App\Facades\SSH;
use App\Models\Server;
use App\Plugins\RegisterViews;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Commands\DeploySplash;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Plugin;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    File::deleteDirectory(Settings::directory());
    Settings::flush();

    (new Plugin)->boot();
    foreach (RegisterViews::get() as $name => $path) {
        View::addNamespace($name, $path);
    }
    Artisan::registerCommand(app(DeploySplash::class));
});

test('the command deploys to every server with a webserver', function () {
    SSH::fake();
    $bare = Server::factory()->create(['user_id' => $this->user->id, 'project_id' => $this->user->current_project_id]);

    $this->artisan('custom-splash:deploy')
        ->expectsOutputToContain("{$this->server->id} {$this->server->name}: deployed")
        ->doesntExpectOutputToContain("{$bare->id} {$bare->name}")
        ->assertSuccessful();

    SSH::assertExecutedContains('sudo mkdir -p /var/www/vito-splash');
});

test('the command skips a server without a webserver when asked for it', function () {
    SSH::fake();
    $bare = Server::factory()->create(['user_id' => $this->user->id, 'project_id' => $this->user->current_project_id]);

    $this->artisan('custom-splash:deploy', ['server' => [$bare->id]])
        ->expectsOutputToContain("{$bare->id} {$bare->name}: no webserver, skipped")
        ->assertSuccessful();
});
