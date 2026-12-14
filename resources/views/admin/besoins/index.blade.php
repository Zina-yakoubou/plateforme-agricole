@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Besoins en intrants </h1>
        </div>
    </div>

    {{-- Cartes de synthèse par intrant --}}
    @if($totaux->isNotEmpty())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($totaux as $total)
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-gray-500">{{ $total->nom }}</p>
                    <p class="mt-1 text-lg font-bold text-gray-900">
                        {{ number_format((float) $total->total, 2, ',', ' ') }} {{ $total->unite }}
                    </p>
                    <p class="mt-0.5 text-xs text-gray-400">{{ $total->parcelles }} parcelle(s)</p>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Filtres --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.besoins.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label for="prefecture_id" class="block text-xs font-medium text-gray-500 mb-1">Préfecture</label>
                <select name="prefecture_id" id="prefecture_id" class="w-full rounded-lg border-gray-300 text-xs">
                    <option value="">Toutes</option>
                    @foreach($prefectures as $pref)
                        <option value="{{ $pref->idPrefecture }}" @selected(request('prefecture_id') == $pref->idPrefecture)>
                            {{ $pref->nom }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="campagne_id" class="block text-xs font-medium text-gray-500 mb-1">Campagne</label>
                <select name="campagne_id" id="campagne_id" class="w-full rounded-lg border-gray-300 text-xs">
                    <option value="">Toutes</option>
                    @foreach($campagnes as $campagne)
                        <option value="{{ $campagne->idCampagne }}" @selected(request('campagne_id') == $campagne->idCampagne)>
                            {{ $campagne->libelle }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="culture_id" class="block text-xs font-medium text-gray-500 mb-1">Culture</label>
                <select name="culture_id" id="culture_id" class="w-full rounded-lg border-gray-300 text-xs">
                    <option value="">Toutes</option>
                    @foreach($cultures as $culture)
                        <option value="{{ $culture->idCulture }}" @selected(request('culture_id') == $culture->idCulture)>
                            {{ $culture->nomCulture }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="intrant_id" class="block text-xs font-medium text-gray-500 mb-1">Intrant</label>
                <select name="intrant_id" id="intrant_id" class="w-full rounded-lg border-gray-300 text-xs">
                    <option value="">Tous</option>
                    @foreach($intrants as $intrant)
                        <option value="{{ $intrant->idIntrant }}" @selected(request('intrant_id') == $intrant->idIntrant)>
                            {{ $intrant->nom }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="village_id" class="block text-xs font-medium text-gray-500 mb-1">Village</label>
                <select name="village_id" id="village_id" class="w-full rounded-lg border-gray-300 text-xs">
                    <option value="">Tous</option>
                    @foreach($listeVillages as $village)
                        <option value="{{ $village->idVillage }}" @selected(request('village_id') == $village->idVillage)>
                            {{ $village->nom }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="producteur" class="block text-xs font-medium text-gray-500 mb-1">Producteur</label>
                <input type="text" name="producteur" id="producteur" value="{{ request('producteur') }}"
                       placeholder="Nom ou prénom..." class="w-full rounded-lg border-gray-300 text-xs">
            </div>

            <div class="sm:col-span-2 lg:col-span-6 flex justify-end gap-2 pt-1">
                <button type="submit" class="inline-flex items-center rounded-lg bg-[#006a4f] px-4 py-2 text-xs font-semibold text-white hover:bg-[#156c52]">
                    Filtrer
                </button>
                <a href="{{ route('admin.besoins.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
                    Réinitialiser
                </a>
            </div>
        </form>
    </div>

    {{-- Tableau --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
            <thead class="bg-gray-50 text-gray-600 font-semibold uppercase">
                <tr>
                    <th class="px-4 py-3">Producteur</th>
                    <th class="px-4 py-3">Préfecture / Village</th>
                    <th class="px-4 py-3">Culture</th>
                    <th class="px-4 py-3">Intrant</th>
                    <th class="px-4 py-3">Quantité prévue</th>
                    <th class="px-4 py-3">Date évaluation</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                @forelse($besoins as $besoin)
                    @php
                        $exploitant = $besoin->cultureParcelle?->parcelle?->exploitation?->exploitant;
                        $geo = $infosGeo->get($besoin->culture_parcelle_id);
                    @endphp
                    <tr class="hover:bg-emerald-50/40">
                        <td class="px-4 py-3 font-medium text-gray-900">
                            {{ $exploitant?->nom }} {{ $exploitant?->prenom }}
                        </td>
                        <td class="px-4 py-3 text-gray-700">
                            <div>{{ $geo->prefecture_nom ?? '—' }}</div>
                            <div class="text-gray-400">{{ $geo->village_nom ?? '—' }}</div>
                        </td>
                        <td class="px-4 py-3 text-gray-700">
                            {{ $besoin->cultureParcelle?->culture?->nomCulture ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-gray-700">
                            {{ $besoin->intrant?->nom ?? '—' }}
                        </td>
                        <td class="px-4 py-3 font-semibold text-gray-900">
                            {{ number_format((float) $besoin->quantitePrevue, 2, ',', ' ') }} {{ $besoin->unite }}
                        </td>
                        <td class="px-4 py-3 text-gray-600">
                            {{ $besoin->dateEvaluation?->format('d/m/Y') ?? '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                            Aucun besoin trouvé pour ces critères.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($besoins->hasPages())
            <div class="border-t border-gray-200 px-4 py-3">
                {{ $besoins->links() }}
            </div>
        @endif
    </div>
</div>
@endsection