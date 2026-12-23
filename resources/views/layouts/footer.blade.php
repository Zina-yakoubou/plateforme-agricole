<footer class="border-t border-gray-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-6 py-4 text-center sm:flex-row sm:text-left">

        <div class="text-sm text-gray-500">
            © {{ date('Y') }}
            <span class="font-semibold text-gray-700">{{ $appNom ?? config('app.name', 'SIRA') }}</span>.
            Tous droits réservés.
        </div>

        <div class="text-xs text-gray-400">
            Système d’Information et de Recensement Agricole — {{ $appOrganisme ?? 'Préfecture de Mô' }}
        </div>

    </div>
</footer>
