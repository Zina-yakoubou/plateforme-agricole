@extends('layouts.app')

@section('title', 'Contrôle qualité & Validation')

@section('content')

@php
    $campagneCloturee = $campagneActive && isset($campagneActive->statut) && $campagneActive->statut !== 'active';
@endphp

<div class="space-y-6">

    {{-- =========================================================
         EN-TÊTE DE LA PAGE ET FIL D'ARIANE
    ========================================================== --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

        <div>
            {{-- FIL D'ARIANE --}}
            <div class="mb-2 flex items-center gap-2 text-sm text-gray-500">
                <span>Supervision</span>
                <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
                </svg>
                <span class="text-gray-700">Contrôle qualité & Validation</span>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-semibold tracking-tight text-[#212529]">
                    Contrôle qualité par village
                </h1>

                <span class="rounded-full bg-[#e5f2ee] px-3 py-1 text-xs font-semibold text-[#006a4f]">
                    SIRA-Mô
                </span>

                @if($campagneActive)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                        Campagne {{ $campagneActive->libelle ?? $campagneActive->nom ?? 'en cours' }}
                    </span>
                @endif
            </div>

            <p class="mt-1 text-sm text-gray-500">
                Contrôle sur pièces des recensements collectés, validation par lot et transmission.
            </p>
        </div>

        {{-- ACTIONS GLOBALES DE LA PAGE --}}
        @if($villageSelectionne && $recensementsVillage->where('statut', 'valide')->count() > 0 && ! $campagneCloturee)
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    form="form_envoi_fiches_global"
                    class="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                    Transmettre les fiches validées
                </button>
            </div>
        @endif

    </div>


    {{-- =========================================================
         NOTIFICATIONS ET ALERTES
    ========================================================== --}}
    @if ($campagneCloturee)
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm font-medium text-amber-900">
            Campagne clôturée : consultation uniquement, aucune validation, correction ou transmission n'est possible.
        </div>
    @endif

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-[#e5f2ee] p-4 text-sm font-medium text-[#00503b]">
            <div class="flex items-center gap-2">
                <svg class="h-5 w-5 text-[#006a4f]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold mb-1">Veuillez corriger les erreurs suivantes :</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    {{-- =========================================================
         STATISTIQUES RAPIDES
    ========================================================== --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">

        {{-- Total --}}
        <div class="rounded-lg border border-[#e5e7eb] bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.05)]">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-semibold text-[#212529]">{{ $stats['questionnaires'] ?? 0 }}</p>
                    <p class="mt-1 text-sm text-gray-500">Total fiches</p>
                </div>
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-gray-100 text-gray-600">
                    <svg class="h-5.5 w-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l5 5v11a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- À contrôler --}}
        <div class="rounded-lg border border-[#e5e7eb] bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.05)]">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-semibold text-amber-700">{{ $stats['a_controler'] ?? 0 }}</p>
                    <p class="mt-1 text-sm text-gray-500">À contrôler</p>
                </div>
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <svg class="h-5.5 w-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- À corriger --}}
        <div class="rounded-lg border border-[#e5e7eb] bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.05)]">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-semibold text-red-600">{{ $stats['corrections'] ?? 0 }}</p>
                    <p class="mt-1 text-sm text-gray-500">À corriger</p>
                </div>
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-red-50 text-red-600">
                    <svg class="h-5.5 w-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Validées --}}
        <div class="rounded-lg border border-[#e5e7eb] bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.05)]">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-semibold text-[#006a4f]">{{ $stats['valides'] ?? 0 }}</p>
                    <p class="mt-1 text-sm text-gray-500">Validées</p>
                </div>
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-[#e5f2ee] text-[#006a4f]">
                    <svg class="h-5.5 w-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Envoyées --}}
        <div class="rounded-lg border border-[#e5e7eb] bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.05)]">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-semibold text-blue-600">{{ $stats['envoyes'] ?? 0 }}</p>
                    <p class="mt-1 text-sm text-gray-500">Transmises</p>
                </div>
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                    <svg class="h-5.5 w-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8" />
                    </svg>
                </div>
            </div>
        </div>

    </div>


    {{-- =========================================================
         SÉLECTION DU VILLAGE ET FILTRES
    ========================================================== --}}
    <div class="rounded-lg border border-[#e5e7eb] bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.05)]">
        <form method="GET" action="{{ route('superviseur.controle-qualite.index') }}">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">

                <div class="relative flex-1">
                    <label for="village_id" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">
                        Sélectionner un village
                    </label>
                    <div class="relative">
                        <select
                            id="village_id"
                            name="village_id"
                            onchange="this.form.submit()"
                            class="w-full rounded-lg border border-[#e5e7eb] bg-white py-3 pl-4 pr-10 text-sm font-medium text-[#212529] focus:border-[#006a4f] focus:outline-none focus:ring-2 focus:ring-[#006a4f]/10"
                        >
                            @forelse ($villages as $village)
                                @php
                                    $nomVillage = $village->nom ?? $village->nomVillage ?? $village->libelle ?? ('Village #' . $village->getKey());
                                    $idVillage = $village->idVillage ?? $village->getKey();
                                @endphp
                                <option value="{{ $idVillage }}" @selected((int) ($villageSelectionne?->idVillage ?? 0) === (int) $idVillage)>
                                    {{ $nomVillage }} ({{ $village->canton->nomCanton ?? $village->canton->nom ?? 'Canton' }})
                                </option>
                            @empty
                                <option value="">Aucun village affecté sous votre supervision</option>
                            @endforelse
                        </select>
                    </div>
                </div>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#006a4f] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#156c52]">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    Charger les fiches
                </button>

            </div>
        </form>
    </div>


    {{-- =========================================================
         TABLEAU ET LISTE DES FICHES DE RECENSEMENT
    ========================================================== --}}
    <div class="overflow-hidden rounded-lg border border-[#e5e7eb] bg-white shadow-[0_1px_2px_rgba(0,0,0,0.05)]">

        @if($villageSelectionne)
            @php
                $nomVillageActif = $villageSelectionne->nom
                    ?? $villageSelectionne->nomVillage
                    ?? $villageSelectionne->libelle
                    ?? ('Village #' . $villageSelectionne->getKey());
            @endphp

            <div class="flex flex-col gap-2 border-b border-[#e5e7eb] px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-[#212529]">
                        Fiches de recensement — {{ $nomVillageActif }}
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Vérifiez l'exactitude des informations saisies par l'agent avant de valider ou de renvoyer en correction.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <span class="text-sm text-gray-500">
                        <span class="font-semibold text-[#006a4f]">{{ $recensementsVillage->count() }}</span> fiche(s)
                    </span>
                </div>
            </div>

            @if($recensementsVillage->count())

                <form method="POST" action="{{ route('superviseur.envoyerFiches') }}" id="form_envoi_fiches_global">
                    @csrf
                </form>

                <div class="divide-y divide-[#e5e7eb]">
                    @foreach($recensementsVillage as $recensement)
                        @php
                            $statut = $recensement->statut;

                            $badgeClass = match ($statut) {
                                'valide'     => 'bg-[#e5f2ee] text-[#00503b]',
                                'envoye'     => 'bg-blue-50 text-blue-800',
                                'a_corriger' => 'bg-red-50 text-red-700',
                                'termine',
                                'pret_a_soumettre',
                                'soumis'     => 'bg-amber-50 text-amber-800',
                                default      => 'bg-gray-100 text-gray-600',
                            };

                            $dotClass = match ($statut) {
                                'valide'     => 'bg-[#006a4f]',
                                'envoye'     => 'bg-blue-600',
                                'a_corriger' => 'bg-red-500',
                                'termine',
                                'pret_a_soumettre',
                                'soumis'     => 'bg-amber-500',
                                default      => 'bg-gray-400',
                            };

                            $libelleStatut = match ($statut) {
                                'valide'           => 'Validée',
                                'envoye'           => 'Transmise',
                                'a_corriger'       => 'À corriger',
                                'termine',
                                'pret_a_soumettre',
                                'soumis'           => 'À contrôler',
                                'en_cours'         => 'En cours',
                                default            => 'Brouillon',
                            };
                        @endphp

                        <div class="p-6 transition hover:bg-[#f8faf9] space-y-4">

                            {{-- LIGNE D'EN-TÊTE DU MÉNAGE / MAISON --}}
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-start gap-3">
                                    @if ($statut === 'valide' && ! $campagneCloturee)
                                        <div class="pt-1">
                                            <input
                                                type="checkbox"
                                                name="recensement_ids[]"
                                                value="{{ $recensement->idRecensement }}"
                                                form="form_envoi_fiches_global"
                                                class="h-4 w-4 rounded border-[#e5e7eb] text-[#006a4f] focus:ring-[#006a4f]/20"
                                            >
                                        </div>
                                    @endif

                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#e5f2ee] text-sm font-semibold text-[#006a4f]">
                                        {{ strtoupper(substr($recensement->maison?->numeroMaison ?? 'M', -2)) }}
                                    </div>

                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h3 class="font-semibold text-[#212529]">
                                                Maison N° {{ $recensement->maison?->numeroMaison ?? ('#' . $recensement->maison_id) }}
                                            </h3>
                                            @if ($recensement->maison?->nomChef)
                                                <span class="text-xs text-gray-500">(Chef maison : {{ $recensement->maison->nomChef }})</span>
                                            @endif
                                        </div>

                                        <p class="mt-0.5 text-xs text-gray-500">
                                            Agent : <span class="font-medium text-gray-700">{{ $recensement->agent?->name ?? 'Agent inconnu' }}</span>
                                            @if ($recensement->dateTerminaison)
                                                · Transmis par l'agent le {{ $recensement->dateTerminaison->format('d/m/Y à H:i') }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $badgeClass }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
                                        {{ $libelleStatut }}
                                    </span>
                                </div>
                            </div>

                            {{-- MOTIF DE REJET EN CAS DE RETOUR À L'AGENT --}}
                            @if ($recensement->motifRejet)
                                <div class="rounded-lg border border-red-200 bg-red-50/60 p-3.5 text-xs text-red-800">
                                    <div class="flex items-start gap-2">
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <div>
                                            <span class="font-semibold">Remarque envoyée à l'agent :</span>
                                            <p class="mt-0.5 text-red-700">{{ $recensement->motifRejet }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- RENSEIGNEMENTS DU MÉNAGE / EXPLOITATION --}}
                            <div class="rounded-lg border border-[#e5e7eb] bg-[#f8faf9] p-4 space-y-3">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Ménages rattachés ({{ $recensement->menages->count() }})
                                </p>

                                @forelse ($recensement->menages as $menage)
                                    <div class="rounded-lg border border-[#e5e7eb] bg-white p-3.5 space-y-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e5e7eb] pb-2">
                                            <span class="font-semibold text-[#212529] text-sm">
                                                Ménage N° {{ $menage->numeroMenage }} — Chef : {{ $menage->nomChef }} {{ $menage->prenomChef }} (Sexe: {{ $menage->sexeChef }})
                                            </span>
                                            <span class="text-xs text-gray-500 bg-gray-100 px-2.5 py-1 rounded-full font-medium">
                                                Hommes : {{ $menage->nombreHommes ?? 0 }} · Femmes : {{ $menage->nombreFemmes ?? 0 }} · Garçons : {{ $menage->nombreGarcons ?? 0 }} · Filles : {{ $menage->nombreFilles ?? 0 }}
                                            </span>
                                        </div>

                                        {{-- EXPLOITANTS DU MÉNAGE --}}
                                        @forelse ($menage->exploitants as $exploitant)
                                            @php
                                                $exploitation = $exploitant->exploitation ?? null;
                                                $parcelles = $exploitation?->parcelles ?? collect();
                                            @endphp
                                            <div class="pl-3 border-l-2 border-[#006a4f] space-y-1 py-1">
                                                <p class="text-xs text-gray-700">
                                                    Exploitant : <span class="font-semibold text-[#212529]">{{ $exploitant->nom }} {{ $exploitant->prenom }}</span>
                                                    @if ($exploitant->typePiece && $exploitant->typePiece !== 'aucune')
                                                        <span class="text-gray-500 font-mono text-[11px]">({{ strtoupper($exploitant->typePiece) }} : {{ $exploitant->numeroPiece ?? 'Non renseigné' }})</span>
                                                    @endif
                                                </p>

                                                @if ($exploitation)
                                                    <p class="text-xs text-gray-600 pl-2">
                                                        Nature : <span class="font-medium text-gray-800">{{ ucfirst($exploitation->typeExploitation ?? '-') }}</span>
                                                        · Parcelles : <span class="font-medium text-gray-800">{{ $parcelles->count() }}</span>
                                                        (Superficie cumulée : <span class="font-semibold text-[#006a4f]">{{ number_format((float) $parcelles->sum('superficie'), 2) }} ha</span>)
                                                    </p>
                                                @else
                                                    <p class="text-xs text-gray-400 italic pl-2">Aucune exploitation déclarée.</p>
                                                @endif
                                            </div>
                                        @empty
                                            <p class="text-xs text-gray-400 italic">Aucun exploitant renseigné dans ce ménage.</p>
                                        @endforelse
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-400 italic">Aucun ménage collecté sur ce recensement.</p>
                                @endforelse
                            </div>

                            {{-- ACTIONS INDIVIDUELLES SUR LA FICHE --}}
                            @if ($statut !== 'envoye' && ! $campagneCloturee)
                                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between border-t border-[#e5e7eb] pt-3">
                                    {{-- Valider --}}
                                    <div>
                                        <button
                                            type="submit"
                                            form="form_valider_{{ $recensement->uid }}"
                                            class="inline-flex items-center gap-2 rounded-lg bg-[#006a4f] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#156c52]"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            Valider la fiche
                                        </button>
                                    </div>

                                    {{-- Formulaire de renvoi --}}
                                    <div class="flex flex-col sm:flex-row gap-2 flex-1 max-w-xl">
                                        <input
                                            type="text"
                                            name="motifRejet"
                                            form="form_renvoyer_{{ $recensement->uid }}"
                                            placeholder="Motif de renvoi à l'agent..."
                                            required
                                            class="flex-1 rounded-lg border border-[#e5e7eb] py-2 px-3 text-xs text-[#212529] placeholder:text-gray-400 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/10"
                                        >
                                        <button
                                            type="submit"
                                            form="form_renvoyer_{{ $recensement->uid }}"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                                            </svg>
                                            Renvoyer
                                        </button>
                                    </div>
                                </div>
                            @elseif ($statut === 'envoye')
                                <div class="border-t border-[#e5e7eb] pt-2">
                                    <p class="text-xs font-medium text-blue-700 flex items-center gap-1.5">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        Fiche transmise le {{ $recensement->dateEnvoi?->format('d/m/Y à H:i') ?? '—' }}
                                    </p>
                                </div>
                            @endif

                        </div>
                    @endforeach
                </div>

            @else

                <div class="px-6 py-16 text-center">
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-[#e5f2ee] text-[#006a4f]">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l5 5v11a2 2 0 01-2 2z" />
                        </svg>
                    </div>

                    <p class="font-semibold text-[#212529]">
                        Aucune fiche enregistrée pour ce village
                    </p>

                    <p class="mt-1 text-sm text-gray-500">
                        Les fiches de recensement transmises par les agents du village « {{ $nomVillageActif }} » s'afficheront ici pour contrôle.
                    </p>
                </div>

            @endif

            {{-- FORMULAIRES INDIVIDUELS LIÉS (ÉVITE L'IMBRICATION HTML DES <FORM>) --}}
            @foreach ($recensementsVillage as $recensement)
                @if ($recensement->statut !== 'envoye' && ! $campagneCloturee)
                    <form
                        id="form_valider_{{ $recensement->uid }}"
                        method="POST"
                        action="{{ route('superviseur.recensements.valider', $recensement) }}"
                        class="hidden"
                    >
                        @csrf
                    </form>

                    <form
                        id="form_renvoyer_{{ $recensement->uid }}"
                        method="POST"
                        action="{{ route('superviseur.recensements.renvoyer', $recensement) }}"
                        class="hidden"
                    >
                        @csrf
                    </form>
                @endif
            @endforeach

        @else

            <div class="px-6 py-16 text-center">
                <p class="font-semibold text-[#212529]">Aucun village sélectionné</p>
                <p class="mt-1 text-sm text-gray-500">Veuillez choisir un village ci-dessus pour consulter ses fiches à contrôler.</p>
            </div>

        @endif

    </div>

</div>

@endsection