<?php

use App\Facades\SSH;
use App\Models\Server;
use App\Plugins\RegisterViews;
use App\Services\Webserver\Nginx;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Actions\Customize;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Jobs\DeploySplashJob;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Plugin;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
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
});

afterEach(function () {
    File::deleteDirectory(Settings::directory());
    Settings::flush();
});

function customizeInput(array $overrides = []): array
{
    return array_merge(Settings::defaults(), ['deploy_all' => false], $overrides);
}

function actionUrl(Server $server, string $action): string
{
    return route('server-features.action', ['server' => $server, 'feature' => Plugin::FEATURE, 'action' => $action]);
}

test('customize saves the settings and deploys the page to the server', function () {
    SSH::fake();

    $this->actingAs($this->user)
        ->post(actionUrl($this->server, 'customize'), customizeInput(['brand' => 'Acme', 'accent_color' => '#123456']))
        ->assertRedirect()
        ->assertSessionHas('success', 'Splash page saved and deployed.');

    Settings::flush();
    expect(Settings::get('brand'))->toBe('Acme')
        ->and(Settings::get('accent_color'))->toBe('#123456');

    SSH::assertExecutedContains('sudo mkdir -p /var/www/vito-splash');
});

test('customize rejects colors and links it cannot use', function () {
    SSH::fake();

    $this->actingAs($this->user)
        ->post(actionUrl($this->server, 'customize'), customizeInput([
            'accent_color' => 'red',
            'primary_url' => 'javascript:alert(1)',
            'primary_label' => 'Click',
        ]))
        ->assertSessionHasErrors(['accent_color', 'primary_url']);

    expect(File::exists(Settings::settingsPath()))->toBeFalse();
});

test('customize stores custom html and can remove it again', function () {
    SSH::fake();

    $this->actingAs($this->user)
        ->post(actionUrl($this->server, 'customize'), customizeInput(['custom_html' => '<p>Ours</p>']))
        ->assertSessionHas('success');

    expect(Settings::customHtml())->toBe('<p>Ours</p>');

    $this->actingAs($this->user)
        ->post(actionUrl($this->server, 'customize'), customizeInput(['remove_custom_html' => true]))
        ->assertSessionHas('success');

    expect(Settings::customHtml())->toBeNull();
});

test('customize can queue the page for every other server', function () {
    SSH::fake();
    Queue::fake([DeploySplashJob::class]);

    $other = Server::factory()->create([
        'user_id' => $this->user->id,
        'project_id' => $this->user->current_project_id,
    ]);
    $other->services()->create(['type' => Nginx::type(), 'name' => Nginx::id(), 'version' => 'latest']);
    Server::factory()->create(['user_id' => $this->user->id, 'project_id' => $this->user->current_project_id]);

    $this->actingAs($this->user)
        ->post(actionUrl($this->server, 'customize'), customizeInput(['deploy_all' => true]))
        ->assertSessionHas('success', 'Splash page saved and deployed. Deploying to 1 other server.');

    Queue::assertPushed(DeploySplashJob::class, 1);
    Queue::assertPushed(DeploySplashJob::class, fn (DeploySplashJob $job): bool => $job->server->is($other));
});

test('deploy writes the page to the server', function () {
    SSH::fake();

    $this->actingAs($this->user)
        ->post(actionUrl($this->server, 'deploy'), ['deploy_all' => false])
        ->assertSessionHas('success', 'Splash page deployed.');

    SSH::assertExecutedContains('sudo mkdir -p /var/www/vito-splash');
});

test('deploy reports a failing server', function () {
    SSH::fake()->execWillFail();

    $this->actingAs($this->user)
        ->post(actionUrl($this->server, 'deploy'), ['deploy_all' => false])
        ->assertSessionHas('error');
});

test('the customize form shows the saved settings and warns about custom html', function () {
    Settings::save(['brand' => 'Acme']);
    Settings::saveCustomHtml(str_repeat('x', 4096));

    $form = collect((new Customize($this->server))->form()->toArray())
        ->keyBy('name');

    expect($form['brand']['default'])->toBe('Acme')
        ->and($form['custom_html_in_use']['label'])->toBe('Custom HTML in use (4 KB)')
        ->and($form['custom_html']['default'])->toBe('')
        ->and($form)->toHaveKey('remove_custom_html');
});
