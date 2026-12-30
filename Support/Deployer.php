<?php

declare(strict_types=1);

namespace App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support;

use App\Models\Server;
use App\Services\Webserver\AbstractWebserver;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Jobs\DeploySplashJob;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Plugin;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class Deployer
{
    /**
     * Writes the splash page (and Vito's default vhost) to the server, the same way Vito does when it
     * installs the webserver, then reloads the webserver. Returns false when the server has none.
     */
    public static function deploy(Server $server): bool
    {
        $webserver = $server->webserver();
        if ($webserver === null) {
            return false;
        }

        $handler = $webserver->handler();
        if (! $handler instanceof AbstractWebserver) {
            return false;
        }

        $page = SplashPage::render();
        $handler->deploySplash();
        $webserver->reload();
        self::remember($server, ['hash' => hash('sha256', $page), 'at' => now()->toIso8601String()]);

        return true;
    }

    /**
     * What this plugin last put on the server: current, older, failed or unknown (never deployed by the plugin; Vito
     * may still have written the page itself when it installed the webserver).
     *
     * @return array{state: string, at: ?CarbonImmutable}
     */
    public static function status(Server $server, string $currentPage): array
    {
        $saved = $server->feature_data[Plugin::FEATURE] ?? [];

        return [
            'state' => match (true) {
                isset($saved['failed_at']) => 'failed',
                ! isset($saved['hash']) => 'unknown',
                $saved['hash'] === hash('sha256', $currentPage) => 'current',
                default => 'older',
            },
            'at' => isset($saved['failed_at']) || isset($saved['at']) ? CarbonImmutable::parse($saved['failed_at'] ?? $saved['at']) : null,
        ];
    }

    public static function failed(Server $server): void
    {
        self::remember($server, [...$server->feature_data[Plugin::FEATURE] ?? [], 'failed_at' => now()->toIso8601String()]);
    }

    /**
     * @param  array<string, string>  $data
     */
    private static function remember(Server $server, array $data): void
    {
        $server->feature_data = [...$server->feature_data ?? [], Plugin::FEATURE => $data];
        $server->save();
    }

    /**
     * @return Collection<int, Server>
     */
    public static function serversWithWebserver(): Collection
    {
        return Server::query()->get()->filter(fn (Server $server): bool => $server->webserver() !== null)->values();
    }

    /**
     * @param  Collection<int, Server>  $servers
     */
    public static function queue(Collection $servers): void
    {
        foreach ($servers as $server) {
            dispatch(new DeploySplashJob($server))->onQueue('ssh');
        }
    }
}
