<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-900">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
        <!-- Icons -->
        <script src="https://unpkg.com/lucide@latest"></script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            body { 
                font-family: 'Inter', sans-serif; 
                -webkit-tap-highlight-color: transparent;
            }
            /* Smooth scrolling untuk layar HP */
            html {
                scroll-behavior: smooth;
            }
        </style>
    </head>
    <body class="font-sans antialiased text-slate-100 bg-slate-900 min-h-screen flex flex-col">
        
        <div class="min-h-screen flex flex-col bg-slate-900">
            <!-- Navigation Header / Navbar Mobile & Desktop -->
            @include('layouts.navigation')

            <!-- Page Heading (Responsif Padding) -->
            @if (isset($header))
                <header class="bg-slate-800/80 border-b border-slate-800 sticky top-0 z-10 backdrop-blur-md">
                    <div class="max-w-7xl mx-auto py-3.5 px-4 sm:px-6 lg:px-8 flex items-center justify-between">
                        <div class="text-lg sm:text-xl font-bold text-white tracking-tight">
                            {{ $header }}
                        </div>
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main class="flex-1 w-full max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-6">
                {{ $slot }}
            </main>

            <!-- Footer Ringkas Mobile (Opsional) -->
            <footer class="mt-auto py-4 text-center text-xs text-slate-600 border-t border-slate-800/50">
                &copy; {{ date('Y') }} {{ config('app.name', 'Laravel') }}. All rights reserved.
            </footer>
        </div>

        <script>
            // Inisialisasi ikon Lucide
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            });
        </script>
    </body>
</html>