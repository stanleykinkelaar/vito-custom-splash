<?php

declare(strict_types=1);

namespace App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Http;

use App\Models\Server;
use App\Models\User;
use App\Plugins\PluginPage;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Plugin;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Deployer;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Settings;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\SplashPage;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * The page is shared by every server in Vito, so only administrators may change it. Everyone else sees it, and may
 * deploy it to the servers they can update.
 *
 * Not named or built as a controller: Vito's architecture tests reserve both for App\Http\Controllers.
 */
class SplashSettingsPage
{
    public function show(Request $request): View|Responsable
    {
        $user = $request->user();
        $current = SplashPage::render();

        // Vito can show plugin pages between its own menus since the release after 4.4.0.
        $embedded = class_exists(PluginPage::class);

        $data = [
            'embedded' => $embedded,
            'settings' => [...Settings::all(), ...array_intersect_key($request->old(), Settings::all())],
            'html' => $request->old('custom_html') ?? Settings::customHtml() ?? '',
            'preview' => $current,
            'canEdit' => $user->isAdmin(),
            'project' => $user->currentProject,
            'servers' => $this->servers($user, 'view')->map(fn (Server $server): array => [
                'server' => $server,
                'canDeploy' => $user->can('update', $server),
                ...Deployer::status($server, $current),
            ])->all(),
        ];

        /** @var view-string $view */
        $view = Plugin::VIEWS.'::splash-settings';

        return $embedded ? PluginPage::make($view, $data)->title('Splash page') : view($view, $data);
    }

    public function save(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validator = Validator::make($request->all(), $this->rules());
        $html = (string) $request->input('custom_html');

        if ($validator->fails() || ($request->input('page') === Settings::PAGE_HTML && trim($html) === '')) {
            return back()->withInput()->with('error', implode(' ', $validator->errors()->all()) ?: 'Paste your HTML first.');
        }

        // An empty box keeps the saved HTML, so switching to another page and back loses nothing.
        if (trim($html) !== '') {
            Settings::saveCustomHtml($html);
        }
        Settings::save([...$validator->validated(), 'show_hostname' => $request->boolean('show_hostname'), 'dark_mode' => $request->boolean('dark_mode')]);

        if (! $request->boolean('deploy')) {
            return back()->with('success', 'Splash page saved. Servers keep their current page until you deploy it.');
        }

        return $this->queue($this->servers($request->user(), 'update'), 'Splash page saved. ');
    }

    /**
     * The page as it would look with the values in the form, without saving them.
     */
    public function preview(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validator = Validator::make($request->all(), $this->rules());

        // Half a color or link while someone types is no reason to blank the preview.
        if ($validator->fails()) {
            return response(implode(' ', $validator->errors()->all()), 422);
        }

        $settings = Settings::all();
        foreach ($settings as $key => $value) {
            $settings[$key] = is_bool($value) ? $request->boolean($key) : (string) $request->input($key);
        }

        // Scripts in custom HTML must never run as part of Vito, also not when this address is opened by itself.
        return response(SplashPage::render($settings, (string) $request->input('custom_html')))
            ->header('Content-Security-Policy', 'sandbox allow-scripts');
    }

    public function deploy(Request $request): RedirectResponse
    {
        $servers = $this->servers($request->user(), 'update');

        if ($request->filled('server')) {
            $servers = $servers->where('id', $request->integer('server'))->values();
            abort_if($servers->isEmpty(), 403);
        }

        return $this->queue($servers);
    }

    /**
     * @param  Collection<int, Server>  $servers
     */
    private function queue(Collection $servers, string $saved = ''): RedirectResponse
    {
        Deployer::queue($servers);

        return back()->with('success', $saved.($servers->isEmpty()
            ? 'There are no servers with a webserver to deploy to.'
            : 'Deploying to '.$servers->pluck('name')->implode(', ').'. Refresh this page in a few seconds to see the result.'));
    }

    /**
     * Servers with a webserver in the current project, limited to what the user may do.
     *
     * @return Collection<int, Server>
     */
    private function servers(User $user, string $ability): Collection
    {
        return $user->currentProject->servers()
            ->orderBy('name')
            ->get()
            ->filter(fn (Server $server): bool => $user->can($ability, $server) && $server->webserver() !== null)
            ->values();
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return Settings::rules() + ['custom_html' => ['nullable', 'string', 'max:'.Settings::MAX_HTML_BYTES]];
    }
}
