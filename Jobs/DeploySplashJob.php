<?php

declare(strict_types=1);

namespace App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Jobs;

use App\Models\Server;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Deployer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class DeploySplashJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public Server $server) {}

    public function handle(): void
    {
        Deployer::deploy($this->server);
    }

    public function failed(Throwable $e): void
    {
        Deployer::failed($this->server);
    }
}
