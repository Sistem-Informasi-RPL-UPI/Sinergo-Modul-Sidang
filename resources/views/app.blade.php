<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title inertia>{{ config('app.name', 'SINERGO - Modul Sidang') }}</title>
        @fonts
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @inertiaHead
        <style>
            @keyframes sinergo-spin {
                to {
                    transform: rotate(360deg);
                }
            }
            #sinergo-boot-loader {
                position: fixed;
                inset: 0;
                z-index: 9999;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1rem;
                background: #f4f8ff;
                transition: opacity 220ms ease-out;
            }
            .sinergo-boot-card {
                width: 100%;
                max-width: 22rem;
                border-radius: 1.25rem;
                border: 1px solid #dce6fb;
                background: #ffffff;
                padding: 1.5rem 1.75rem;
                text-align: center;
                box-shadow: 0 18px 40px rgba(11, 42, 76, 0.1);
                font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
            }
            .sinergo-boot-spinner {
                width: 2.25rem;
                height: 2.25rem;
                margin: 0 auto 0.75rem;
                border-radius: 9999px;
                border: 3px solid #dce6fb;
                border-top-color: #0300b7;
                animation: sinergo-spin 0.75s linear infinite;
            }
            .sinergo-boot-kicker {
                margin: 0;
                font-size: 0.6875rem;
                font-weight: 700;
                letter-spacing: 0.14em;
                text-transform: uppercase;
                color: #0300b7;
            }
            .sinergo-boot-title {
                margin: 0.375rem 0 0;
                font-size: 0.9375rem;
                font-weight: 700;
                color: #14213d;
            }
        </style>
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900">
        <div id="sinergo-boot-loader" role="status" aria-live="polite">
            <div class="sinergo-boot-card">
                <div class="sinergo-boot-spinner" aria-hidden="true"></div>
                <p class="sinergo-boot-kicker">SINERGO · Prodi RPL UPI</p>
                <p class="sinergo-boot-title">Memuat Modul Sidang Tugas Akhir...</p>
            </div>
        </div>
        @inertia
    </body>
</html>
