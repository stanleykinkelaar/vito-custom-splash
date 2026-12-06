<?php

declare(strict_types=1);

namespace App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Actions;

use App\DTOs\DynamicField;
use App\DTOs\DynamicForm;
use App\Exceptions\SSHError;
use App\ServerFeatures\Action;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Deployer;
use Illuminate\Http\Request;
use Throwable;

class Deploy extends Action
{
    public function name(): string
    {
        return 'Deploy';
    }

    public function active(): bool
    {
        return true;
    }

    public function form(): ?DynamicForm
    {
        return DynamicForm::make([
            DynamicField::make('about')
                ->alert()
                ->label('Write the current splash page to this server')
                ->description('Use this after installing the plugin, or for a server that still shows an older page.'),
            DynamicField::make('deploy_all')->checkbox()->label('Deploy to all servers')->default(false),
        ]);
    }

    public function handle(Request $request): void
    {
        if ($request->boolean('deploy_all')) {
            $count = Deployer::queueAll();
            $request->session()->flash('success', "Deploying the splash page to {$count} ".str('server')->plural($count).'.');

            return;
        }

        try {
            if (! Deployer::deploy($this->server)) {
                $request->session()->flash('error', 'This server has no webserver.');

                return;
            }
        } catch (SSHError $e) {
            $request->session()->flash('error', $e->getLog()?->getContent(30) ?? $e->getMessage());

            return;
        } catch (Throwable $e) {
            report($e);
            $request->session()->flash('error', 'Deploying failed: '.$e->getMessage());

            return;
        }

        $request->session()->flash('success', 'Splash page deployed.');
    }
}
