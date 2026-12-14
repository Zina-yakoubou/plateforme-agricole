@extends('layouts.app')

@section('title', 'Recensements de la maison')
{{-- @section('page-title', 'Recensements de la maison')
@section('page-subtitle', 'Historique et suivi des passages par habitation') --}}

@section('content')

<div class="space-y-6">

    {{-- =========================================================
         EN-TÊTE
    ========================================================== --}}
    <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">

        <div>
            <div class="flex items-center gap-2">

                <h1 class="text-2xl font-semibold tracking-tight text-[#212529]">
                    Recensements de la maison
                </h1>

                <span class="rounded-full bg-[#e5f2ee] px-3 py-1
                             text-xs font-semibold text-[#006a4f]">
                    SIRA-Mô
                </span>

            </div>
        </div>

        {{-- =====================================================
             NOUVEAU RECENSEMENT (ASSOCIÉ AU VILLAGE DE LA MAISON)
        ====================================================== --}}
        <div>
            @if(request('maison_id'))
                @php
                    $maisonCourante = $maison ?? \App\Models\Maison::find(request('maison_id'));

                    $affectationCorrespondante = null;
                    $recensementExistant = null;

                    if ($maisonCourante) {
                        $affectationCorrespondante = \App\Models\Affectation::where('statut', 'active')
                            ->where('village_id', $maisonCourante->village_id)
                            ->whereHas('equipe.membres', fn ($q) => $q->where('users.id', auth()->id()))
                            ->first();

                        if ($affectationCorrespondante) {
                            $recensementExistant = \App\Models\Recensement::where('campagne_id', $affectationCorrespondante->campagne_id)
                                ->where('maison_id', $maisonCourante->idMaison)
                                ->first();
                        }
                    }
                @endphp

                @if($recensementExistant)
                    <a
                        href="{{ route('agent.recensements.show', $recensementExistant->idRecensement) }}"
                        class="inline-flex items-center gap-2 rounded-lg
                               border border-[#006a4f]/30 bg-[#e5f2ee]
                               px-4 py-2.5 text-sm font-semibold text-[#006a4f]
                               transition hover:bg-[#006a4f] hover:text-white"
                    >
                        @if($recensementExistant->statut === 'a_corriger')
                            Corriger le recensement renvoyé
                        @elseif(in_array($recensementExistant->statut, ['termine', 'valide', 'envoye'], true))
                            Consulter le recensement de la campagne
                        @else
                            Continuer le recensement en cours
                        @endif
                    </a>

                @elseif($affectationCorrespondante && $maisonCourante)
                    <form
                        action="{{ route('agent.recensements.commencer', ['affectation' => $affectationCorrespondante->idAffectation, 'maison' => $maisonCourante->idMaison]) }}"
                        method="POST"
                        onsubmit="this.querySelector('button').disabled = true;"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 rounded-lg
                                   bg-[#006a4f] px-4 py-2.5
                                   text-sm font-semibold text-white
                                   shadow-sm transition
                                   hover:bg-[#156c52]
                                   focus:outline-none focus:ring-2
                                   focus:ring-[#006a4f]/30
                                   disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Créer un nouveau recensement
                        </button>
                    </form>
                @else
                    <span class="inline-block rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-700">
                        ⚠️ Aucune affectation active pour le village de cette maison.
                    </span>
                @endif
            @endif
        </div>

    </div>


    {{-- =========================================================
         MESSAGES
    ========================================================== --}}
    @if(session('success'))
        <div class="flex items-start gap-3 rounded-lg border border-[#b7dfd2] bg-[#e5f2ee] px-4 py-3 text-sm text-[#006a4f]">
            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if(session('info'))
        <div class="flex items-start gap-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700">
            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 21a9 9 0 100-18"/>
            </svg>
            <span>{{ session('info') }}</span>
        </div>
    @endif


    {{-- =========================================================
         LISTE DES RECENSEMENTS
    ========================================================== --}}
    <div class="overflow-hidden rounded-lg border border-[#e5e7eb] bg-white shadow-[0_1px_2px_rgba(0,0,0,0.05)]">

        {{-- FILTRES / RECHERCHE --}}
        <div class="rounded-lg border border-[#e5e7eb] bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.05)]">
            <form method="GET" action="{{ route('agent.recensements.index') }}">
                @if(request('maison_id'))
                    <input type="hidden" name="maison_id" value="{{ request('maison_id') }}">
                @endif

                <div class="flex flex-col gap-3 lg:flex-row">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35m2.35-5.65a8 8 0 11-16 0 8 8 0 0116 0z"/>
                        </svg>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search ?? '' }}"
                            placeholder="Rechercher par campagne, numéro de maison ou adresse..."
                            class="w-full rounded-lg border border-[#e5e7eb] bg-white py-3 pl-11 pr-4 text-sm text-[#212529] placeholder:text-gray-400 focus:border-[#006a4f] focus:outline-none focus:ring-2 focus:ring-[#006a4f]/10"
                        >
                    </div>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#006a4f] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#156c52]"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35m2.35-5.65a8 8 0 11-16 0 8 8 0 0116 0z"/>
                        </svg>
                        Rechercher
                    </button>

                    @if(request()->filled('search'))
                        <a
                            href="{{ route('agent.recensements.index', request('maison_id') ? ['maison_id' => request('maison_id')] : []) }}"
                            class="inline-flex items-center justify-center rounded-lg border border-[#e5e7eb] bg-white px-4 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                        >
                            Réinitialiser
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- EN-TÊTE DU TABLEAU --}}
        <div class="flex flex-col gap-3 border-b border-[#e5e7eb] px-6 py-5 sm:flex-row sm:items-center sm:justify-between"></div>

        {{-- TABLEAU --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] text-sm">
                <thead class="bg-[#f8faf9]">
                    <tr class="border-b border-[#e5e7eb]">
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">N°</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Campagne</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Maison De</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Dernière modification</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">Statut</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#e5e7eb]">
                    @forelse($recensements as $recensement)
                        @php
                            $showUrl = route('agent.recensements.show', $recensement->idRecensement);
                        @endphp

                        <tr
                            data-href="{{ $showUrl }}"
                            class="group cursor-pointer transition hover:bg-[#f8faf9]"
                        >

                            <td class="px-6 py-4 text-sm text-gray-400">
                                {{ $loop->iteration + (($recensements->currentPage() - 1) * $recensements->perPage()) }}
                            </td>

                            <td class="px-6 py-4">
                                <span class="font-semibold text-[#212529]">
                                    {{ $recensement->campagne->libelle ?? 'Campagne Agricole' }}
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-800">
                                    {{ $recensement->maison->nom ?? '—' }}
                                </div>
                            </td>

                            <td class="px-6 py-4 text-xs text-gray-500">
                                {{ $recensement->dateDerniereModification ? \Illuminate\Support\Carbon::parse($recensement->dateDerniereModification)->format('d/m/Y à H:i') : '—' }}
                            </td>

                            <td class="px-6 py-4 text-center">
                                @if($recensement->statut === 'a_corriger')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                        À corriger
                                    </span>
                                @elseif($recensement->statut === 'envoye')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                                        Transmis
                                    </span>
                                @elseif(in_array($recensement->statut, ['termine', 'valide'], true))
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                        {{ $recensement->statut === 'valide' ? 'Validé' : 'Terminé' }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                        En cours
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-right" onclick="event.stopPropagation()">
                                <div class="flex items-center justify-end gap-2">

                                    @if(in_array($recensement->statut, ['termine', 'valide', 'envoye'], true))
                                        <a
                                            href="{{ $showUrl }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-[#e5e7eb] bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-sm transition hover:border-[#006a4f] hover:bg-[#e5f2ee] hover:text-[#006a4f]"
                                        >
                                            <svg class="h-4 w-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            Consulter
                                        </a>
                                    @elseif($recensement->statut === 'a_corriger')
                                        <a
                                            href="{{ $showUrl }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-700 shadow-sm transition hover:bg-red-600 hover:text-white"
                                        >
                                            Corriger
                                        </a>
                                    @else
                                        <a
                                            href="{{ $showUrl }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-[#006a4f]/30 bg-[#e5f2ee] px-3.5 py-2 text-xs font-semibold text-[#006a4f] shadow-sm transition hover:bg-[#006a4f] hover:text-white"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                            Continuer
                                        </a>
                                    @endif

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-[#e5f2ee] text-[#006a4f]">
                                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l5 5v11a2 2 0 01-2 2z"/>
                                        </svg>
                                    </div>
                                    <p class="font-semibold text-[#212529]">Aucun recensement trouvé</p>
                                    <p class="mt-1 text-sm text-gray-500">
                                        Aucun historique de recensement n'est enregistré pour cette habitation.
                                    </p>
                                    @if(request()->filled('search'))
                                        <a
                                            href="{{ route('agent.recensements.index', request('maison_id') ? ['maison_id' => request('maison_id')] : []) }}"
                                            class="mt-4 text-sm font-semibold text-[#006a4f] hover:underline"
                                        >
                                            Réinitialiser les filtres
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($recensements->hasPages())
            <div class="border-t border-[#e5e7eb] px-6 py-4">
                {{ $recensements->withQueryString()->links() }}
            </div>
        @endif

    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('tr[data-href]').forEach(function (row) {
            row.addEventListener('click', function (e) {
                if (e.target.closest('a, button, input, select, textarea, form, label')) {
                    return;
                }
                if (window.getSelection && window.getSelection().toString().length > 0) {
                    return;
                }
                const url = this.getAttribute('data-href');
                if (url) {
                    window.location.href = url;
                }
            });
        });
    });
</script>

@endsection