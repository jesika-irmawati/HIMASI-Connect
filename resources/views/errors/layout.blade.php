<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — HIMASI Connect</title>
    @include('partials.theme-init')
    <style>
        :root {
            --himasi-blue: #1d4ed8;
            --himasi-blue-dark: #163a8a;
            --himasi-blue-light: #eaf2fd;
            --himasi-pink: #f2a7c3;
            --himasi-gray: #5b6472;
            --himasi-border: #dbe3ef;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: linear-gradient(160deg, var(--himasi-blue-light) 0%, #ffffff 55%, #fdf1f6 100%);
            color: #1f2937;
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
            line-height: 1.6;
        }

        .error-card {
            width: 100%;
            max-width: 560px;
            padding: 40px 32px;
            border: 1px solid var(--himasi-border);
            border-top: 6px solid var(--himasi-blue);
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 18px 45px rgba(22, 58, 138, 0.12);
            text-align: center;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 24px;
            color: var(--himasi-blue-dark);
            font-weight: 700;
            letter-spacing: 0.02em;
        }

        .brand-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: var(--himasi-blue);
            color: #ffffff;
            font-size: 18px;
        }

        .error-code {
            margin: 0;
            color: var(--himasi-blue);
            font-size: 64px;
            font-weight: 800;
            letter-spacing: 0.04em;
            line-height: 1;
        }

        h1 {
            margin: 16px 0 12px;
            font-size: 26px;
            line-height: 1.3;
        }

        .message {
            margin: 0 auto;
            max-width: 420px;
            color: var(--himasi-gray);
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin-top: 28px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            border: 1px solid transparent;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--himasi-blue);
            color: #ffffff;
        }

        .btn-primary:hover,
        .btn-primary:focus {
            background: var(--himasi-blue-dark);
        }

        .btn-secondary {
            border-color: var(--himasi-border);
            color: var(--himasi-blue-dark);
        }

        .btn-secondary:hover,
        .btn-secondary:focus {
            border-color: var(--himasi-pink);
        }

        .footer {
            margin: 28px 0 0;
            color: #8a94a6;
            font-size: 13px;
        }

        @media (max-width: 480px) {
            .error-card {
                padding: 32px 20px;
            }

            .error-code {
                font-size: 52px;
            }

            h1 {
                font-size: 22px;
            }
        }

        html[data-bs-theme="dark"] {
            --himasi-blue-light: #172a4f;
            --himasi-gray: #aab6c8;
            --himasi-border: #2b3a52;
            --himasi-surface: #16203a;
        }

        html[data-bs-theme="dark"] body {
            background: linear-gradient(160deg, #0f172a 0%, #16203a 55%, #1b1630 100%);
            color: #e5e7eb;
        }

        html[data-bs-theme="dark"] .error-card {
            background: var(--himasi-surface);
            border-color: var(--himasi-border);
            color: #e5e7eb;
            box-shadow: 0 18px 45px rgba(0, 0, 0, 0.35);
        }

        html[data-bs-theme="dark"] .brand {
            color: #8fb2ff;
        }

        html[data-bs-theme="dark"] .error-code {
            color: #8fb2ff;
        }

        html[data-bs-theme="dark"] .message {
            color: #aab6c8;
        }

        html[data-bs-theme="dark"] .btn-secondary {
            border-color: var(--himasi-border);
            color: #cbd5e1;
        }

        html[data-bs-theme="dark"] .footer {
            color: #8b98ad;
        }
    </style>
</head>
<body>
    <main class="error-card" role="main">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">H</span>
            <span>HIMASI Connect</span>
        </div>

        <p class="error-code" aria-hidden="true">@yield('code')</p>
        <h1>@yield('heading')</h1>
        <p class="message">@yield('message')</p>

        <div class="actions">
            <a class="btn btn-primary" href="{{ url('/') }}">{{ __('Kembali ke Beranda') }}</a>
        </div>

        <p class="footer">{{ __('Sistem Informasi HIMASI — Himpunan Mahasiswa Sistem Informasi') }}</p>
    </main>
</body>
</html>
