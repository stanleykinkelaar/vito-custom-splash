<?php

declare(strict_types=1);

namespace App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support;

use App\Models\Server;
use App\Services\Webserver\AbstractWebserver;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Jobs\DeploySplashJob;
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

        $handler->deploySplash();
        $webserver->reload();

        return true;
    }

    /**
     * @return Collection<int, Server>
     */
    public static function serversWithWebserver(): Collection
    {
        return Server::query()->get()->filter(fn (Server $server): bool => $server->webserver() !== null)->values();
    }

    /**
     * Queues a deploy for every server with a webserver, except the one given. Returns how many were queued.
     */
    public static function queueAll(?Server $except = null): int
    {
        $count = 0;
        foreach (self::serversWithWebserver() as $server) {
            if ($except !== null && $server->is($except)) {
                continue;
            }
            dispatch(new DeploySplashJob($server))->onQueue('ssh');
            $count++;
        }

        return $count;
    }
}
