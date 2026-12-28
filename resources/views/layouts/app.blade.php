<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'SIRA') }}</title>
        <meta name="theme-color" content="#14532d">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="{{ $appNom ?? config('app.name', 'SIRA') }}">
        <link rel="manifest" href="/manifest.json">
        <link rel="apple-touch-icon" href="/images/pwa-192.png">


    {{-- Police --}}
    <link rel="preconnect" href="https://fonts.bunny.net">

    <link
        href="https://fonts.bunny.net/css?family=poppins:400,500,600,700&display=swap"
        rel="stylesheet"
    >

    {{-- Vite --}}
    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    {{-- Styles globaux --}}
    <style>
        [x-cloak]{
            display:none !important;
        }

        html{
            scroll-behavior:smooth;
        }

        body{
            font-family:'Poppins',sans-serif;
            background:#f8faf9;
            overflow-x:hidden;
        }

        /* Scrollbar discrète */
        ::-webkit-scrollbar{
            width:6px;
            height:6px;
        }

        ::-webkit-scrollbar-thumb{
            background:#cbd5e1;
            border-radius:999px;
        }

        ::-webkit-scrollbar-track{
            background:transparent;
        }
    </style>

</head>

<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        });
    }
</script>


<body class="bg-[#f8faf9] text-slate-800 antialiased">

<div
    x-data="{
        sidebarOpen:false,
        sidebarCollapsed:false,

        toggleSidebar(){
            this.sidebarOpen=!this.sidebarOpen;
        },

        closeSidebar(){
            this.sidebarOpen=false;
        }
    }"
    class="relative flex min-h-screen"
>

    {{-- ================= OVERLAY MOBILE ================= --}}
    <div
        x-cloak
        x-show="sidebarOpen"
        x-transition.opacity
        @click="closeSidebar()"
        class="fixed inset-0 z-40 bg-black/40 lg:hidden">
    </div>

    {{-- ================= SIDEBAR ================= --}}
    @include('layouts.sidebar')

    {{-- ================= CONTENU ================= --}}
    <div class="flex min-w-0 flex-1 flex-col">

        {{-- Navbar --}}
        @include('layouts.navbar')

        {{-- Contenu principal --}}
        <main class="flex-1">

            <div class="w-full px-3 py-4 sm:px-5 lg:px-8 lg:py-6">

                {{-- Messages Flash bien positionnés et compacts --}}
                @if(session('error'))
                    <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700 shadow-sm">
                        {{ session('error') }}
                    </div>
                @endif

                @if(session('success'))
                    <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-700 shadow-sm">
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('warning'))
                    <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-800 shadow-sm">
                        {{ session('warning') }}
                    </div>
                @endif

                @yield('content')

            </div>

        </main>

        {{-- Footer --}}
        @include('layouts.footer')

    </div>

</div>

{{-- Scripts spécifiques aux vues --}}
@stack('scripts')

</body>

</html>