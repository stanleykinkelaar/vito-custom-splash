<?php

declare(strict_types=1);

namespace App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Actions;

use App\DTOs\DynamicField;
use App\DTOs\DynamicForm;
use App\Exceptions\SSHError;
use App\ServerFeatures\Action;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Deployer;
use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Settings;
use Illuminate\Http\Request;
use Throwable;

class Customize extends Action
{
    public function name(): string
    {
        return 'Customize';
    }

    public function active(): bool
    {
        return true;
    }

    /**
     * Vito builds this form whenever it serializes a server, so it only reads the small settings file
     * and never includes the custom HTML itself.
     */
    public function form(): ?DynamicForm
    {
        try {
            $s = Settings::all();
            $htmlSize = Settings::customHtmlSize();
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        $fields = [
            DynamicField::make('about')
                ->alert()
                ->label('Shared by all servers')
                ->description('Saving updates the page on this server. Turn on "Deploy to all servers" to update the others too.'),
        ];

        if ($htmlSize > 0) {
            $fields[] = DynamicField::make('custom_html_in_use')
                ->alert()
                ->options(['type' => 'warning'])
                ->label('Custom HTML in use ('.max(1, (int) round($htmlSize / 1024)).' KB)')
                ->description('Servers get your own HTML, so the text and color fields below have no effect until you remove it.');
        }

        $fields[] = DynamicField::make('page')->select()->label('Page')
            ->options([Settings::PAGE_CUSTOM, Settings::PAGE_VITO])->default($s['page'])
            ->description('"Vito default page" puts back the page Vito ships with.');
        $fields[] = DynamicField::make('brand')->text()->label('Name')->default($s['brand'])
            ->description('Shown at the top and in the footer. Leave empty to show no name.');
        $fields[] = DynamicField::make('title')->text()->label('Browser tab title')->default($s['title'])->half();
        $fields[] = DynamicField::make('heading')->text()->label('Heading')->default($s['heading'])->half();
        $fields[] = DynamicField::make('message')->textarea()->label('Message')->default($s['message']);
        $fields[] = DynamicField::make('primary_label')->text()->label('Button text')->default($s['primary_label'])->half();
        $fields[] = DynamicField::make('primary_url')->text()->label('Button link')->default($s['primary_url'])
            ->placeholder('https://example.com')->half();
        $fields[] = DynamicField::make('secondary_label')->text()->label('Second button text')->default($s['secondary_label'])->half();
        $fields[] = DynamicField::make('secondary_url')->text()->label('Second button link')->default($s['secondary_url'])
            ->placeholder('https://example.com/contact')->half();
        $fields[] = DynamicField::make('footer')->text()->label('Footer')->default($s['footer'])
            ->description('Leave empty for "© <year> <name>".');
        $fields[] = DynamicField::make('accent_color')->text()->label('Accent color')->default($s['accent_color'])->third();
        $fields[] = DynamicField::make('background_color')->text()->label('Background')->default($s['background_color'])->third();
        $fields[] = DynamicField::make('text_color')->text()->label('Text color')->default($s['text_color'])->third();
        $fields[] = DynamicField::make('show_hostname')->checkbox()->label('Show the requested hostname')->default($s['show_hostname']);
        $fields[] = DynamicField::make('dark_mode')->checkbox()->label('Dark version for visitors in dark mode')->default($s['dark_mode']);
        $fields[] = DynamicField::make('custom_html')->textarea()->label('Custom HTML')->default('')
            ->placeholder('<!DOCTYPE html>…')
            ->description('Optional: a complete page that replaces the one built from the fields above. It is written as is. Leave empty to keep the current one.');

        if ($htmlSize > 0) {
            $fields[] = DynamicField::make('remove_custom_html')->checkbox()->label('Remove the custom HTML')->default(false);
        }

        $fields[] = DynamicField::make('deploy_all')->checkbox()->label('Deploy to all servers')->default(false);

        return DynamicForm::make($fields);
    }

    public function handle(Request $request): void
    {
        $values = $request->validate(Settings::rules() + [
            'custom_html' => ['nullable', 'string', 'max:'.Settings::MAX_HTML_BYTES],
            'remove_custom_html' => ['boolean'],
            'deploy_all' => ['boolean'],
        ]);

        Settings::save($values);

        $html = (string) ($values['custom_html'] ?? '');
        if (trim($html) !== '') {
            Settings::saveCustomHtml($html);
        } elseif ($request->boolean('remove_custom_html')) {
            Settings::removeCustomHtml();
        }

        try {
            Deployer::deploy($this->server);
        } catch (SSHError $e) {
            $request->session()->flash('error', 'Saved, but deploying failed: '.($e->getLog()?->getContent(30) ?? $e->getMessage()));

            return;
        } catch (Throwable $e) {
            report($e);
            $request->session()->flash('error', 'Saved, but deploying failed: '.$e->getMessage());

            return;
        }

        $queued = $request->boolean('deploy_all') ? Deployer::queueAll(except: $this->server) : 0;

        $request->session()->flash('success', $queued > 0
            ? "Splash page saved and deployed. Deploying to {$queued} other ".str('server')->plural($queued).'.'
            : 'Splash page saved and deployed.');
    }
}
