@php
    use App\Vito\Plugins\Stanleykinkelaar\VitoCustomSplash\Support\Color;

    $brand = trim((string) $settings['brand']);
    $footer = trim((string) $settings['footer']);
    $onAccent = Color::readableOn((string) $settings['accent_color']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="{{ $settings['dark_mode'] ? 'light dark' : 'light' }}">
    <meta name="theme-color" content="{{ $settings['background_color'] }}">
    <title>{{ $settings['title'] !== '' ? $settings['title'] : ($brand !== '' ? $brand : 'Nothing here yet') }}</title>
    <style>
        :root {
            --bg: {{ $settings['background_color'] }};
            --text: {{ $settings['text_color'] }};
            --accent: {{ $settings['accent_color'] }};
            --on-accent: {{ $onAccent }};
            --muted: color-mix(in srgb, var(--text) 68%, var(--bg));
            --faint: color-mix(in srgb, var(--text) 52%, var(--bg));
            --line: color-mix(in srgb, var(--text) 12%, var(--bg));
            --surface: color-mix(in srgb, var(--bg) 70%, #FFFFFF);
            --grid: color-mix(in srgb, var(--text) 7%, transparent);
            --sans: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            --mono: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            --ease: cubic-bezier(0.16, 1, 0.3, 1);
        }
@if ($settings['dark_mode'])

        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0C1117;
                --text: #E8ECF1;
                --accent: color-mix(in srgb, {{ $settings['accent_color'] }} 75%, #FFFFFF);
                --on-accent: #0C1117;
                --surface: #131A22;
                --grid: rgba(232, 236, 241, 0.05);
            }
        }
@endif

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            background: var(--bg);
            color: var(--text);
            font-family: var(--sans);
            font-size: 17px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(var(--grid) 1px, transparent 1px),
                linear-gradient(90deg, var(--grid) 1px, transparent 1px);
            background-size: 80px 80px;
            -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 40%, #000, transparent);
            mask-image: radial-gradient(ellipse 80% 60% at 50% 40%, #000, transparent);
            pointer-events: none;
        }

        header, main, footer {
            position: relative;
            width: calc(100% - 48px);
            max-width: 912px;
            margin: 0 auto;
        }

        header { padding-top: 32px; min-height: 64px; }

        .brand {
            font-weight: 800;
            font-size: 1.4rem;
            letter-spacing: -0.03em;
        }

        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 64px 0;
        }

        .host {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            align-self: flex-start;
            max-width: 100%;
            padding: 6px 12px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--surface);
            color: var(--muted);
            font-family: var(--mono);
            font-size: 0.8rem;
        }

        .host i {
            flex: none;
            width: 8px;
            height: 8px;
            border-radius: 2px;
            background: var(--accent);
        }

        .host span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        h1 {
            margin-top: 28px;
            font-weight: 750;
            font-size: clamp(2.4rem, 7vw, 4.75rem);
            line-height: 1.04;
            letter-spacing: -0.035em;
            text-wrap: balance;
        }

        .message {
            margin-top: 24px;
            max-width: 34em;
            color: var(--muted);
            font-size: 1.1rem;
            text-wrap: pretty;
        }

        .actions { margin-top: 40px; display: flex; flex-wrap: wrap; gap: 12px; }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 13px 22px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            text-decoration: none;
            transition: transform 0.4s var(--ease), border-color 0.2s;
        }

        .btn:hover { transform: translateY(-2px); }
        .btn:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; }
        .btn-primary { background: var(--accent); color: var(--on-accent); }
        .btn-secondary { border: 1px solid var(--line); background: var(--surface); color: var(--text); }
        .btn-secondary:hover { border-color: var(--accent); }

        footer {
            padding: 24px 0 32px;
            border-top: 1px solid var(--line);
            color: var(--faint);
            font-size: 0.82rem;
        }

        @media (prefers-reduced-motion: no-preference) {
            .rise { opacity: 0; transform: translateY(20px); animation: rise 0.8s var(--ease) forwards; }
            .rise:nth-child(2) { animation-delay: 80ms; }
            .rise:nth-child(3) { animation-delay: 160ms; }
            .rise:nth-child(4) { animation-delay: 240ms; }
            @keyframes rise { to { opacity: 1; transform: none; } }
        }
    </style>
</head>
<body>
    <header>
@if ($brand !== '')
        <span class="brand">{{ $brand }}</span>
@endif
    </header>

    <main>
@if ($settings['show_hostname'])
        <p class="host rise"><i aria-hidden="true"></i><span id="host">This server</span></p>
@endif
        <h1 class="rise">{{ $settings['heading'] }}</h1>
@if ($settings['message'] !== '')
        <p class="message rise">{{ $settings['message'] }}</p>
@endif
@if ($settings['primary_url'] !== '' || $settings['secondary_url'] !== '')
        <div class="actions rise">
@if ($settings['primary_url'] !== '')
            <a class="btn btn-primary" href="{{ $settings['primary_url'] }}">{{ $settings['primary_label'] }}</a>
@endif
@if ($settings['secondary_url'] !== '')
            <a class="btn btn-secondary" href="{{ $settings['secondary_url'] }}">{{ $settings['secondary_label'] }}</a>
@endif
        </div>
@endif
    </main>

@if ($footer !== '' || $brand !== '')
    <footer>{{ $footer !== '' ? $footer : '© '.date('Y').' '.$brand }}</footer>
@endif
@if ($settings['show_hostname'])
    <script>
        (function () {
            if (location.hostname) { document.getElementById('host').textContent = location.hostname; }
        })();
    </script>
@endif
</body>
</html>
