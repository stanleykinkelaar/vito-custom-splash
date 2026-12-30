<?php

use App\Plugins\RegisterViews;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Plugin;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Color;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Settings;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\SplashPage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

uses(TestCase::class);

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

test('the default page uses the default texts and is not indexed', function () {
    $html = view('ssh.services.webserver.vito-splash')->render();

    expect($html)
        ->toContain('<meta name="robots" content="noindex, nofollow">')
        ->toContain('Nothing to see here yet.')
        ->toContain('--accent: #0F766E;')
        ->toContain('prefers-color-scheme: dark')
        ->not->toContain('class="brand"')
        ->not->toContain('<footer>');
});

test('the page shows the configured texts, links and colors', function () {
    Settings::save([
        'brand' => 'Acme Hosting',
        'heading' => 'Coming soon',
        'message' => 'We are setting things up.',
        'primary_label' => 'Visit Acme',
        'primary_url' => 'https://acme.test/',
        'accent_color' => '#FFD000',
        'dark_mode' => false,
        'show_hostname' => false,
    ]);

    $html = SplashPage::render();

    expect($html)
        ->toContain('<span class="brand">Acme Hosting</span>')
        ->toContain('<h1 class="rise">Coming soon</h1>')
        ->toContain('<a class="btn btn-primary" href="https://acme.test/">Visit Acme</a>')
        ->toContain('--accent: #FFD000;')
        ->toContain('--on-accent: #111111;')
        ->toContain('© '.date('Y').' Acme Hosting')
        ->not->toContain('prefers-color-scheme: dark')
        ->not->toContain('id="host"');
});

test('texts are escaped', function () {
    Settings::save(['brand' => '<script>alert(1)</script>', 'heading' => '"Quotes" & <b>tags</b>']);

    $html = SplashPage::render();

    expect($html)
        ->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->toContain('&quot;Quotes&quot; &amp; &lt;b&gt;tags&lt;/b&gt;');
});

test('a color that is not a hex color never reaches the css', function () {
    File::ensureDirectoryExists(Settings::directory());
    File::put(Settings::settingsPath(), json_encode(['accent_color' => 'red; } body { display: none']));

    expect(SplashPage::render())
        ->toContain('--accent: #0F766E;')
        ->not->toContain('display: none');
});

test('custom html is written as is and never compiled as blade', function () {
    $custom = "<!DOCTYPE html>\n<p>{{ \$notBlade }} @php echo 1; @endphp</p>\n";
    Settings::saveCustomHtml($custom);
    Settings::save(['page' => Settings::PAGE_HTML]);

    expect(SplashPage::render())->toBe($custom)
        ->and(view('ssh.services.webserver.vito-splash')->render())->toBe($custom);
});

test('the vito default page can be chosen', function () {
    Settings::save(['page' => Settings::PAGE_VITO]);
    Settings::saveCustomHtml('<p>custom</p>');

    expect(SplashPage::render())
        ->toBe(view()->file(resource_path('views/ssh/services/webserver/vito-splash.blade.php'))->render())
        ->not->toContain('<p>custom</p>');
});

test('the button text color follows the accent color', function (string $accent, string $expected) {
    expect(Color::readableOn($accent))->toBe($expected);
})->with([
    ['#0F766E', '#FFFFFF'],
    ['#FFD000', '#111111'],
    ['#fff', '#111111'],
    ['#000', '#FFFFFF'],
]);

test('settings from before 1.1 keep showing the same page', function (?array $stored, bool $html, string $expected) {
    File::ensureDirectoryExists(Settings::directory());
    if ($stored !== null) {
        File::put(Settings::settingsPath(), json_encode($stored));
    }
    if ($html) {
        Settings::saveCustomHtml('<p>Ours</p>');
    }

    expect(Settings::get('page'))->toBe($expected);
})->with([
    'only custom html' => [null, true, Settings::PAGE_HTML],
    'nothing yet' => [null, false, Settings::PAGE_FIELDS],
    'own page with html' => [['page' => 'Custom page'], true, Settings::PAGE_HTML],
    'own page' => [['page' => 'Custom page'], false, Settings::PAGE_FIELDS],
    'vito page with html' => [['page' => 'Vito default page'], true, Settings::PAGE_VITO],
]);

test('a queue worker that read the settings before sees a later change', function () {
    expect(SplashPage::render())->toContain('Nothing to see here yet.');

    // Another process saves the page.
    File::ensureDirectoryExists(Settings::directory());
    File::put(Settings::settingsPath(), json_encode(['page' => 'fields', 'heading' => 'Changed since']));

    expect(SplashPage::render())->toContain('Changed since');
});
