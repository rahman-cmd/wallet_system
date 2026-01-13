<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Wallet System') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        bkash: {
                            DEFAULT: '#E2136E',
                            dim: 'rgba(226, 19, 110, 0.1)',
                            glow: 'rgba(226, 19, 110, 0.4)',
                        },
                        dark: {
                            bg: '#020617',
                            card: '#0F172A',
                            border: '#1E293B'
                        }
                    },
                }
            }
        }
    </script>
</head>
<body class="antialiased bg-dark-bg text-slate-300 min-h-screen">
    <div id="app"></div>
    <script src="{{ mix('js/app.js') }}"></script>
</body>
</html>
