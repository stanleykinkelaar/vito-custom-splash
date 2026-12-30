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
                ->description('Change the page, see a preview and deploy it to all servers on ')
                ->link('the splash page screen', url('/splash-page')),
        ]);
    }

    public function handle(Request $request): void
    {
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
