@php
    use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Settings;

    $states = [
        'current' => ['ok', 'Current page'],
        'older' => ['warning', 'Older page'],
        'failed' => ['danger', 'Deploy failed'],
        'unknown' => ['', 'Not deployed from here yet'],
    ];
    $pages = [
        Settings::PAGE_FIELDS => ['Your text and colors', 'A page built from the fields below.'],
        Settings::PAGE_HTML => ['Your own HTML', 'A complete page, written exactly as you paste it.'],
        Settings::PAGE_VITO => ['Vito\'s page', 'The page Vito ships with.'],
    ];
    $canDeploy = collect($servers)->contains('canDeploy', true);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ! $embedded && ($appearance ?? 'system') === 'dark'])>
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    {{-- Inside Vito, Vito itself keeps the dark class in step with its theme switch. --}}
    @unless ($embedded)
    <script>
        if ('{{ $appearance ?? 'system' }}' === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.classList.add('dark');
        }
    </script>
    @endunless
    <title>Splash page - {{ config('app.name', 'Vito') }}</title>
    <link rel="icon" href="{{ asset('favicon/favicon-96x96.png') }}" sizes="any" />
    <link rel="preconnect" href="https://fonts.bunny.net" />
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
    <style>
        :root {
            --bg: oklch(1 0 0); --fg: oklch(0.145 0 0); --card: oklch(1 0 0); --muted: oklch(0.556 0 0);
            --border: oklch(0.922 0 0); --subtle: oklch(0.97 0 0); --primary: #5a5bc5; --link: #5a5bc5;
            --warning-bg: oklch(0.97 0.05 85); --warning-fg: oklch(0.45 0.12 70);
            --danger-bg: oklch(0.96 0.03 25); --danger-fg: oklch(0.5 0.2 25);
            --ok-bg: oklch(0.96 0.04 150); --ok-fg: oklch(0.45 0.12 150);
        }
        html.dark {
            --bg: oklch(0.145 0 0); --fg: oklch(0.985 0 0); --card: oklch(0.18 0 0); --muted: oklch(0.708 0 0);
            --border: oklch(0.269 0 0); --subtle: oklch(0.205 0 0); --link: #9a9bea;
            --warning-bg: oklch(0.3 0.06 75); --warning-fg: oklch(0.88 0.12 85);
            --danger-bg: oklch(0.3 0.08 25); --danger-fg: oklch(0.85 0.1 25);
            --ok-bg: oklch(0.3 0.06 150); --ok-fg: oklch(0.85 0.1 150);
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--fg); font: 14px/1.5 'Instrument Sans', ui-sans-serif, system-ui, sans-serif; }
        a { color: var(--link); text-decoration: none; }
        a:hover { text-decoration: underline; }
        main { max-width: 1280px; margin: 0 auto; padding: 24px 16px 48px; }
        nav { font-size: 13px; margin-bottom: 16px; }
        header { margin-bottom: 20px; }
        h1 { font-size: 20px; font-weight: 600; margin: 0; }
        h2 { font-size: 15px; font-weight: 600; margin: 0; padding: 14px 16px; border-bottom: 1px solid var(--border); }
        .muted { color: var(--muted); }
        .small { font-size: 13px; }
        .columns { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 6fr); gap: 16px; align-items: start; }
        @media (max-width: 900px) { .columns { grid-template-columns: minmax(0, 1fr); } }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; margin-bottom: 16px; overflow: hidden; }
        .body { padding: 16px; }
        .fields { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 14px; }
        .fields > * { grid-column: span 6; }
        .fields > .half { grid-column: span 3; }
        .fields > .third { grid-column: span 2; }
        label { display: block; font-size: 13px; font-weight: 500; }
        label.check { display: flex; gap: 8px; align-items: center; }
        input[type=text], input[type=url], textarea { display: block; width: 100%; margin-top: 4px; padding: 7px 10px; border: 1px solid var(--border); border-radius: 8px;
            background: var(--bg); color: var(--fg); font: inherit; font-weight: 400; }
        input[type=color] { display: block; width: 100%; height: 36px; margin-top: 4px; padding: 3px; border: 1px solid var(--border); border-radius: 8px; background: var(--bg); }
        textarea { resize: vertical; }
        textarea.code { font: 12.5px/1.5 ui-monospace, SFMono-Regular, Menlo, monospace; white-space: pre; }
        fieldset { border: 0; margin: 0; padding: 0; min-width: 0; }
        .choice { display: flex; gap: 10px; padding: 10px 16px; border-bottom: 1px solid var(--border); font-weight: 400; cursor: pointer; }
        .choice strong { display: block; font-weight: 500; font-size: 14px; }
        .choice:has(input:checked) { background: var(--subtle); }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .button { height: 34px; padding: 0 14px; border-radius: 8px; border: 1px solid var(--border); background: var(--card); color: var(--fg); font: inherit; font-weight: 500; cursor: pointer; }
        .button:hover { background: var(--subtle); }
        .button.primary { background: var(--primary); border-color: var(--primary); color: #fff; }
        .button.small { height: 28px; padding: 0 10px; }
        .badge { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: 12px; font-weight: 500; background: var(--subtle); white-space: nowrap; }
        .badge.ok { background: var(--ok-bg); color: var(--ok-fg); }
        .badge.warning { background: var(--warning-bg); color: var(--warning-fg); }
        .badge.danger { background: var(--danger-bg); color: var(--danger-fg); }
        .notice { padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; background: var(--subtle); }
        .notice.ok { background: var(--ok-bg); color: var(--ok-fg); }
        .notice.danger { background: var(--danger-bg); color: var(--danger-fg); }
        .row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 16px; border-bottom: 1px solid var(--border); }
        .row:last-child { border-bottom: 0; }
        .row form { margin: 0; }
        #preview { position: relative; height: 560px; background: #fff; }
        #preview iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
    </style>
</head>
<body>
<main>
    @unless ($embedded)
        <nav><a href="{{ url('/servers') }}">← Servers</a></nav>
        {{-- Inside Vito these are already shown as a toast. --}}
        @if (session('success'))
            <div class="notice ok">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="notice danger">{{ session('error') }}</div>
        @endif
    @endunless

    <header>
        <h1>Splash page</h1>
        <div class="muted">What visitors see at an address that points to one of your servers but has no site. The same page is used on every server.</div>
    </header>

    @unless ($canEdit)
        <div class="notice">Only Vito administrators can change this page, because every project shares it.</div>
    @endunless

    <div class="columns">
        <div>
            @if ($canEdit)
                <form method="POST" action="{{ url('/splash-page') }}" id="settings">
                    @csrf
                    <div class="card">
                        <h2>Page</h2>
                        <fieldset>
                            @foreach ($pages as $value => [$label, $description])
                                <label class="choice">
                                    <input type="radio" name="page" value="{{ $value }}" @checked($settings['page'] === $value)>
                                    <span><strong>{{ $label }}</strong><span class="muted small">{{ $description }}</span></span>
                                </label>
                            @endforeach
                        </fieldset>

                        <div class="body" data-page="{{ Settings::PAGE_FIELDS }}">
                            <div class="fields">
                                <label>Name <input type="text" name="brand" value="{{ $settings['brand'] }}" maxlength="60"></label>
                                <label class="half">Heading <input type="text" name="heading" value="{{ $settings['heading'] }}" maxlength="160"></label>
                                <label class="half">Browser tab title <input type="text" name="title" value="{{ $settings['title'] }}" maxlength="120"></label>
                                <label>Message <textarea name="message" rows="4" maxlength="1000">{{ $settings['message'] }}</textarea></label>
                                <label class="half">Button text <input type="text" name="primary_label" value="{{ $settings['primary_label'] }}" maxlength="60"></label>
                                <label class="half">Button link <input type="url" name="primary_url" value="{{ $settings['primary_url'] }}" placeholder="https://example.com"></label>
                                <label class="half">Second button text <input type="text" name="secondary_label" value="{{ $settings['secondary_label'] }}" maxlength="60"></label>
                                <label class="half">Second button link <input type="url" name="secondary_url" value="{{ $settings['secondary_url'] }}" placeholder="https://example.com/contact"></label>
                                <label>Footer <input type="text" name="footer" value="{{ $settings['footer'] }}" maxlength="200" placeholder="© {{ date('Y') }} and the name"></label>
                                @foreach (['accent_color' => 'Accent', 'background_color' => 'Background', 'text_color' => 'Text'] as $name => $label)
                                    @php($hex = (string) $settings[$name])
                                    {{-- A color input only takes six digits. --}}
                                    <label class="third">{{ $label }} <input type="color" name="{{ $name }}" value="{{ strlen($hex) === 4 ? '#'.$hex[1].$hex[1].$hex[2].$hex[2].$hex[3].$hex[3] : $hex }}"></label>
                                @endforeach
                                <label class="check"><input type="checkbox" name="show_hostname" value="1" @checked($settings['show_hostname'])> Show the address the visitor asked for</label>
                                <label class="check"><input type="checkbox" name="dark_mode" value="1" @checked($settings['dark_mode'])> Dark version for visitors in dark mode</label>
                            </div>
                        </div>

                        <div class="body" data-page="{{ Settings::PAGE_HTML }}">
                            <label>HTML <textarea name="custom_html" class="code" rows="16" spellcheck="false" placeholder="&lt;!DOCTYPE html&gt;…">{{ $html }}</textarea></label>
                            <p class="small muted" style="margin: 10px 0 0">Or load a file: <input type="file" id="html-file" accept=".html,.htm,text/html"></p>
                        </div>
                    </div>

                    <div class="actions" style="margin-bottom: 16px">
                        @if ($canDeploy)
                            <button type="submit" class="button primary" name="deploy" value="1">Save and deploy</button>
                        @endif
                        <button type="submit" class="button">Save only</button>
                    </div>
                </form>
            @endif

            <div class="card">
                <h2>Servers in {{ $project->name }}</h2>
                @forelse ($servers as $item)
                    <div class="row">
                        <div>
                            <a href="{{ url('/servers/'.$item['server']->id) }}">{{ $item['server']->name }}</a>
                            <div class="small muted">
                                <span class="badge {{ $states[$item['state']][0] }}">{{ $states[$item['state']][1] }}</span>
                                @if ($item['at'])
                                    <span title="{{ $item['at']->toDayDateTimeString() }}">{{ $item['at']->diffForHumans() }}</span>
                                @endif
                            </div>
                        </div>
                        @if ($item['canDeploy'])
                            <form method="POST" action="{{ url('/splash-page/deploy') }}">
                                @csrf
                                <input type="hidden" name="server" value="{{ $item['server']->id }}">
                                <button type="submit" class="button small">Deploy</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="body muted">No server in this project has a webserver.</div>
                @endforelse
                @if ($canDeploy && count($servers) > 1)
                    <div class="row">
                        <span class="small muted">Writes the saved page.</span>
                        <form method="POST" action="{{ url('/splash-page/deploy') }}">
                            @csrf
                            <button type="submit" class="button small">Deploy to all</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <h2>Preview <span class="muted small" id="preview-note" style="font-weight: 400"></span></h2>
            {{-- Without allow-same-origin, scripts in custom HTML cannot reach Vito. --}}
            <div id="preview"><iframe title="Preview of the splash page" sandbox="allow-scripts" srcdoc="{{ $preview }}"></iframe></div>
        </div>
    </div>
</main>
@if ($canEdit)
<script>
    (() => {
        const form = document.getElementById('settings');
        const box = document.getElementById('preview');
        const note = document.getElementById('preview-note');
        let timer, request;

        const showFields = () => document.querySelectorAll('[data-page]').forEach((part) => {
            part.hidden = part.dataset.page !== form.elements.page.value;
        });

        const preview = async () => {
            request?.abort();
            request = new AbortController();
            try {
                const response = await fetch(@js(url('/splash-page/preview')), { method: 'POST', body: new FormData(form), signal: request.signal });
                const text = await response.text();
                if (! response.ok) {
                    note.textContent = response.status === 422 ? text : 'could not be updated';

                    return;
                }
                note.textContent = 'not saved yet';
                // A new frame each time: changing the old one would add a step to the browser's back button.
                const frame = document.createElement('iframe');
                frame.title = 'Preview of the splash page';
                frame.setAttribute('sandbox', 'allow-scripts');
                frame.srcdoc = text;
                frame.addEventListener('load', () => { while (box.firstElementChild !== frame) box.firstElementChild.remove(); });
                box.append(frame);
            } catch (error) {
                if (error.name !== 'AbortError') note.textContent = 'could not be updated';
            }
        };

        form.addEventListener('input', (event) => {
            if (event.target.name === 'page') showFields();
            if (event.target.type === 'file') return;
            clearTimeout(timer);
            timer = setTimeout(preview, 400);
        });
        document.getElementById('html-file').addEventListener('change', async (event) => {
            if (! event.target.files[0]) return;
            form.elements.custom_html.value = await event.target.files[0].text();
            preview();
        });
        showFields();
    })();
</script>
@endif
</body>
</html>
