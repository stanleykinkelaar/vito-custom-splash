<?php

declare(strict_types=1);

namespace App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Commands;

use App\Models\Server;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Deployer;
use Illuminate\Console\Command;
use Throwable;

class DeploySplash extends Command
{
    protected $signature = 'custom-splash:deploy {server?* : Server ids; every server with a webserver when omitted}';

    protected $description = 'Write the splash page to servers and reload their webserver';

    public function handle(): int
    {
        $ids = $this->argument('server');
        $servers = $ids === [] ? Deployer::serversWithWebserver() : Server::query()->whereIn('id', $ids)->get();

        if ($servers->isEmpty()) {
            $this->warn('No servers found.');

            return self::SUCCESS;
        }

        $failed = false;
        foreach ($servers as $server) {
            try {
                if (Deployer::deploy($server)) {
                    $this->info("{$server->id} {$server->name}: deployed");
                } else {
                    $this->line("{$server->id} {$server->name}: no webserver, skipped");
                }
            } catch (Throwable $e) {
                $failed = true;
                $this->error("{$server->id} {$server->name}: {$e->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
