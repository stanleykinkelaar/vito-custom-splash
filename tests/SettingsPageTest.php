<?php

use App\Models\Project;
use App\Models\Server;
use App\Models\User;
use App\Plugins\RegisterViews;
use App\Services\Webserver\Nginx;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Jobs\DeploySplashJob;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Plugin;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Deployer;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

require_once __DIR__.'/page.php';

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    File::deleteDirectory(Settings::directory());
    Queue::fake([DeploySplashJob::class]);
    $this->user->forceFill(['is_admin' => true])->save();

    (new Plugin)->boot();
    foreach (RegisterViews::get() as $name => $path) {
        View::addNamespace($name, $path);
    }
});

afterEach(function () {
    File::deleteDirectory(Settings::directory());
});

function splashInput(array $overrides = []): array
{
    return array_merge(Settings::defaults(), $overrides);
}

function withWebserver(array $attributes): Server
{
    $server = Server::factory()->create($attributes);
    $server->services()->create(['type' => Nginx::type(), 'name' => Nginx::id(), 'version' => 'latest']);

    return $server;
}

test('an administrator saves the page without touching the servers', function () {
    $this->actingAs($this->user)
        ->post('/splash-page', Arr::except(splashInput(['brand' => 'Acme', 'accent_color' => '#123456']), 'dark_mode'))
        ->assertSessionHas('success');

    expect(Settings::get('brand'))->toBe('Acme')
        ->and(Settings::get('accent_color'))->toBe('#123456')
        ->and(Settings::get('dark_mode'))->toBeFalse();
    Queue::assertNothingPushed();

    page($this->actingAs($this->user)->get('/splash-page'))->assertSee('Acme')->assertSee('Not deployed from here yet');
});

test('colors and links that cannot be used are refused', function () {
    $this->actingAs($this->user)
        ->post('/splash-page', splashInput(['accent_color' => 'red', 'primary_url' => 'javascript:alert(1)', 'primary_label' => 'Click']))
        ->assertSessionHas('error');

    expect(File::exists(Settings::settingsPath()))->toBeFalse();
});

test('own html is kept when another page is chosen', function () {
    $this->actingAs($this->user)->post('/splash-page', splashInput(['page' => 'html']))->assertSessionHas('error', 'Paste your HTML first.');
    $this->actingAs($this->user)->post('/splash-page', splashInput(['page' => 'html', 'custom_html' => '<p>Ours</p>']))->assertSessionHas('success');
    $this->actingAs($this->user)->post('/splash-page', splashInput(['page' => 'vito']))->assertSessionHas('success');

    expect(Settings::get('page'))->toBe('vito')
        ->and(Settings::customHtml())->toBe('<p>Ours</p>');
});

test('save and deploy reaches only servers of this project with a webserver', function () {
    $foreign = withWebserver(['project_id' => Project::factory()->create()->id, 'user_id' => User::factory()->create()->id]);
    $bare = Server::factory()->create(['user_id' => $this->user->id, 'project_id' => $this->user->current_project_id]);

    $this->actingAs($this->user)->post('/splash-page', splashInput(['deploy' => 1]))->assertSessionHas('success');

    Queue::assertPushed(DeploySplashJob::class, 1);
    Queue::assertPushed(DeploySplashJob::class, fn (DeploySplashJob $job): bool => $job->server->is($this->server));

    foreach ([$foreign, $bare] as $server) {
        $this->actingAs($this->user)->post('/splash-page/deploy', ['server' => $server->id])->assertForbidden();
    }
});

test('someone who is not an administrator cannot change the page other projects use too', function () {
    $this->user->forceFill(['is_admin' => false])->save();

    page($this->actingAs($this->user)->get('/splash-page'))->assertSee('Only Vito administrators')->assertDontSee('Save and deploy');
    $this->actingAs($this->user)->post('/splash-page', splashInput(['brand' => 'Mine']))->assertForbidden();
    $this->actingAs($this->user)->post('/splash-page/preview', splashInput())->assertForbidden();

    // Their own server is still theirs to deploy to.
    $this->actingAs($this->user)->post('/splash-page/deploy', ['server' => $this->server->id])->assertSessionHas('success');
    Queue::assertPushed(DeploySplashJob::class, 1);
});

test('the preview shows unsaved values in a sandbox', function () {
    $this->actingAs($this->user)->post('/splash-page/preview', splashInput(['heading' => 'Almost there']))
        ->assertOk()->assertSee('Almost there')->assertHeader('Content-Security-Policy', 'sandbox allow-scripts');
    $this->actingAs($this->user)->post('/splash-page/preview', splashInput(['page' => 'html', 'custom_html' => '<p>Draft</p>']))
        ->assertOk()->assertContent('<p>Draft</p>');
    $this->actingAs($this->user)->post('/splash-page/preview', splashInput(['accent_color' => '#12']))->assertStatus(422);

    expect(File::exists(Settings::settingsPath()))->toBeFalse();
});

test('a deploy that fails shows on the page until one works', function () {
    (new DeploySplashJob($this->server))->failed(new RuntimeException('down'));
    page($this->actingAs($this->user)->get('/splash-page'))->assertSee('Deploy failed');

    expect(Deployer::status($this->server->fresh(), '')['at'])->not->toBeNull();
});
