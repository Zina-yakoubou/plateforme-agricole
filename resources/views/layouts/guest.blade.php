<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>SIRA — Système d'Information et de Recensement Agricole</title>

    {{-- Favicon : même logo que la sidebar --}}
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#14532d">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 font-['Plus_Jakarta_Sans'] text-slate-800 antialiased">

    <div class="flex min-h-screen flex-col">

        <header class="shrink-0 border-b border-slate-200 bg-white">

            {{-- Bandeau supérieur --}}
            <div class="border-b border-slate-100 bg-[#14532d]">
                <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-1.5 text-[10px] text-white sm:px-6 lg:px-8">

                    <span>
                        République Togolaise • Phase pilote : préfecture de Mô
                    </span>

                    <span class="hidden sm:block">
                        Application Web de Recensement Agricole
                    </span>

                </div>
            </div>

            {{-- Barre principale --}}
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">

                {{-- Logo + nom --}}
                <a href="{{ url('/') }}"
                   class="group flex items-center gap-3"
                   aria-label="SIRA - Accueil">

                    <svg
                        viewBox="0 0 64 64"
                        class="h-10 w-10 shrink-0 transition-transform duration-300 group-hover:scale-105 group-hover:-rotate-3"
                        aria-hidden="true"
                    >
                        <rect width="64" height="64" rx="14" fill="#14532d"/>
                        <path d="M43 22 C43 17 38 14.5 32 14.5 C26 14.5 21 17.5 21 22.5
                                 C21 27.5 26 29.5 32 32 C38 34.5 43 36.5 43 41.5
                                 C43 46.5 38 49.5 32 49.5 C26 49.5 21 47 21 42"
                              fill="none" stroke="#ffffff" stroke-width="5.5" stroke-linecap="round"/>
                    </svg>

                    <div>
                        <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">
                            Système agricole
                        </p>

                        <p class="text-lg font-extrabold leading-tight tracking-[0.15em] text-[#14532d]">
                            SIR<span class="text-[#43a842]">A</span>
                        </p>
                    </div>

                </a>

                {{-- Bouton --}}
                <div>
                    @auth
                        <a
                            href="{{ url('/dashboard') }}"
                            class="rounded-md bg-[#14532d] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#0f3d21]"
                        >
                            Tableau de bord
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="rounded-md bg-[#43a842] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#378736]"
                        >
                            Se connecter
                        </a>
                    @endauth
                </div>

            </div>

        </header>

        <main class="flex-1">
            {{ $slot }}
        </main>

        <footer class="shrink-0 border-t border-slate-200 bg-white">

            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-3 text-center sm:flex-row sm:text-left">

                <p class="text-[10px] font-medium text-slate-500">
                    <span class="font-bold tracking-widest text-[#14532d]">SIRA</span>
                    <span class="mx-1 text-slate-300">•</span>
                    Système d'Information et de Recensement Agricole
                </p>

                <p class="text-[10px] text-slate-400">
                    République Togolaise
                    <span class="mx-1 text-slate-300">•</span>
                    © {{ date('Y') }}
                </p>

            </div>

        </footer>

    </div>

</body>

</html>