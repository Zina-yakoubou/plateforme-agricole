@extends('layouts.app')

@section('title', 'Contrôle qualité & Validation')

@section('content')

@php
    $campagneCloturee = $campagneActive && isset($campagneActive->statut) && $campagneActive->statut !== 'active';
    $totalFiches = $villageSelectionne ? $recensementsVillage->count() : 0;
    $nbValidees = $villageSelectionne ? $recensementsVillage->where('statut', 'valide')->count() : 0;
    $nbACorriger = $villageSelectionne ? $recensementsVillage->where('statut', 'a_corriger')->count() : 0;
    $nbTransmises = $villageSelectionne ? $recensementsVillage->where('statut', 'envoye')->count() : 0;
@endphp

<div class="space-y-6">

    {{-- =========================================================
         EN-TÊTE DE LA PAGE
    ========================================================== --}}
    <div class="flex flex-col gap-4 border-b border-gray-200 pb-5 lg:flex-row lg:items-center lg:justify-between">

        <div>
            <nav class="mb-2 flex items-center gap-2 text-xs font-medium text-gray-500">
                <span>Supervision</span>
                <svg class="h-3.5 w-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
                </svg>
                <span class="text-gray-800">Contrôle qualité &amp; Validation</span>
            </nav>

            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-semibold tracking-tight text-gray-900">
                    Contrôle qualité par village
                </h1>

                @if($campagneActive)
                    <span class="inline-flex items-center rounded-md border border-emerald-200 bg-[#e5f2ee] px-2.5 py-0.5 text-xs font-medium text-[#00503b]">
                        {{ $campagneActive->libelle ?? $campagneActive->nom ?? 'Campagne active' }}
                    </span>
                @endif
            </div>

            <p class="mt-1 text-sm text-gray-500">
                Revue des fiches de recensement, validation qualité, retour en correction et transmission.
            </p>
        </div>

        @if($villageSelectionne && $nbValidees > 0 && ! $campagneCloturee)
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    form="form_envoi_fiches_global"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#006a4f] px-4 py-2.5 text-sm font-medium text-white shadow-xs transition hover:bg-[#156c52]"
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
         NOTIFICATIONS
    ========================================================== --}}
    @if ($campagneCloturee)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Campagne clôturée : consultation uniquement, aucune validation, correction ou transmission n'est possible.
        </div>
    @endif

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-[#e5f2ee] px-4 py-3 text-sm font-medium text-[#00503b]">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-semibold mb-1">Veuillez corriger les erreurs suivantes :</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    {{-- =========================================================
         SÉLECTION DU VILLAGE & INDICATEURS
    ========================================================== --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs lg:col-span-7">
            <form method="GET" action="{{ route('superviseur.controle-qualite.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="village_id" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">
                        Village supervisé
                    </label>
                    <select
                        id="village_id"
                        name="village_id"
                        onchange="this.form.submit()"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-[#006a4f] focus:outline-none focus:ring-2 focus:ring-[#006a4f]/15"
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

                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                >
                    Actualiser
                </button>
            </form>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:col-span-5">
            <div class="rounded-xl border border-gray-200 bg-white p-3.5 shadow-xs">
                <p class="text-xs text-gray-500">Fiches</p>
                <p class="mt-1 text-xl font-semibold text-gray-900">{{ $totalFiches }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-3.5 shadow-xs">
                <p class="text-xs text-gray-500">Validées</p>
                <p class="mt-1 text-xl font-semibold text-[#006a4f]">{{ $nbValidees }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-3.5 shadow-xs">
                <p class="text-xs text-gray-500">À corriger</p>
                <p class="mt-1 text-xl font-semibold text-red-700">{{ $nbACorriger }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-3.5 shadow-xs">
                <p class="text-xs text-gray-500">Transmises</p>
                <p class="mt-1 text-xl font-semibold text-blue-700">{{ $nbTransmises }}</p>
            </div>
        </div>

    </div>


    {{-- =========================================================
         TABLEAU / LISTE DES FICHES AVEC RECHERCHE INTÉGRÉE
    ========================================================== --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs">

        @if($villageSelectionne)
            @php
                $nomVillageActif = $villageSelectionne->nom
                    ?? $villageSelectionne->nomVillage
                    ?? $villageSelectionne->libelle
                    ?? ('Village #' . $villageSelectionne->getKey());
            @endphp

            <div class="border-b border-gray-200 bg-gray-50/70 px-6 py-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">
                            Fiches de recensement — {{ $nomVillageActif }}
                        </h2>
                        <p class="text-xs text-gray-500">
                            Recherchez directement dans les fiches du village par maison, chef, agent, ménage ou exploitant.
                        </p>
                    </div>

                    @if($recensementsVillage->count())
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <div class="relative w-full sm:w-80">
                                <svg
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="m21 21-4.35-4.35m1.35-5.65a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"
                                    />
                                </svg>
                                <input
                                    type="search"
                                    id="recherche_fiches_village"
                                    placeholder="Rechercher une fiche..."
                                    class="w-full rounded-lg border border-gray-300 bg-white py-2 pl-9 pr-3 text-xs text-gray-900 placeholder:text-gray-400 focus:border-[#006a4f] focus:outline-none focus:ring-2 focus:ring-[#006a4f]/15"
                                >
                            </div>

                            <span id="compteur_recherche_fiches" class="whitespace-nowrap text-xs text-gray-500">
                                {{ $totalFiches }} fiche(s)
                            </span>

                            <button
                                type="button"
                                id="btn_reset_recherche_fiches"
                                class="hidden rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50"
                            >
                                Effacer
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            @if($recensementsVillage->count())

                <form method="POST" action="{{ route('superviseur.envoyerFiches') }}" id="form_envoi_fiches_global">
                    @csrf
                </form>

                <div id="liste_fiches_village" class="divide-y divide-gray-200">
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
                                default      => 'bg-gray-100 text-gray-700',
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

                            $texteRecherche = collect([
                                $recensement->maison?->numeroMaison,
                                $recensement->maison?->nomChef,
                                $recensement->agent?->name,
                                $libelleStatut,
                                $recensement->menages->map(fn ($m) => ($m->numeroMenage ?? '') . ' ' . ($m->nomChef ?? '') . ' ' . ($m->prenomChef ?? ''))->implode(' '),
                                $recensement->menages->flatMap(fn ($m) => $m->exploitants)->map(fn ($ex) => ($ex->nom ?? '') . ' ' . ($ex->prenom ?? '') . ' ' . ($ex->numeroPiece ?? ''))->implode(' '),
                            ])->filter()->join(' ');
                        @endphp

                        <div
                            class="fiche-recensement p-6 transition hover:bg-gray-50/60 space-y-4"
                            data-recherche="{{ mb_strtolower($texteRecherche) }}"
                        >

                            {{-- EN-TÊTE DE LA FICHE --}}
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-start gap-3">
                                    @if ($statut === 'valide' && ! $campagneCloturee)
                                        <div class="pt-1">
                                            <input
                                                type="checkbox"
                                                name="recensement_ids[]"
                                                value="{{ $recensement->idRecensement }}"
                                                form="form_envoi_fiches_global"
                                                class="h-4 w-4 rounded border-gray-300 text-[#006a4f] focus:ring-[#006a4f]/20"
                                            >
                                        </div>
                                    @endif

                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm font-semibold text-gray-900">
                                                Maison N° {{ $recensement->maison?->numeroMaison ?? ('#' . $recensement->maison_id) }}
                                            </h3>
                                            @if ($recensement->maison?->nomChef)
                                                <span class="text-xs text-gray-500">· Chef : {{ $recensement->maison->nomChef }}</span>
                                            @endif
                                        </div>

                                        <p class="mt-0.5 text-xs text-gray-500">
                                            Agent : <span class="font-medium text-gray-700">{{ $recensement->agent?->name ?? 'Agent inconnu' }}</span>
                                            @if ($recensement->dateTerminaison)
                                                · Soumis le {{ $recensement->dateTerminaison->format('d/m/Y à H:i') }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-semibold {{ $badgeClass }}">
                                    {{ $libelleStatut }}
                                </span>
                            </div>

                            {{-- MOTIF DE REJET --}}
                            @if ($recensement->motifRejet)
                                <div class="rounded-lg border border-red-200 bg-red-50/70 px-3.5 py-2.5 text-xs text-red-800">
                                    <span class="font-semibold">Remarque envoyée à l'agent :</span>
                                    {{ $recensement->motifRejet }}
                                </div>
                            @endif

                            {{-- MÉNAGES & EXPLOITATIONS --}}
                            <div class="rounded-lg border border-gray-200 bg-gray-50/60 p-4 space-y-3">
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Ménages rattachés ({{ $recensement->menages->count() }})
                                </p>

                                @forelse ($recensement->menages as $menage)
                                    <div class="rounded-lg border border-gray-200 bg-white p-3.5 space-y-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-2">
                                            <span class="text-xs font-semibold text-gray-900 sm:text-sm">
                                                Ménage N° {{ $menage->numeroMenage }} — {{ $menage->nomChef }} {{ $menage->prenomChef }} ({{ $menage->sexeChef }})
                                            </span>
                                            <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs text-gray-600">
                                                H: {{ $menage->nombreHommes ?? 0 }} · F: {{ $menage->nombreFemmes ?? 0 }} · G: {{ $menage->nombreGarcons ?? 0 }} · Fi: {{ $menage->nombreFilles ?? 0 }}
                                            </span>
                                        </div>

                                        @forelse ($menage->exploitants as $exploitant)
                                            @php
                                                $exploitation = $exploitant->exploitation ?? null;
                                                $parcelles = $exploitation?->parcelles ?? collect();
                                            @endphp
                                            <div class="border-l-2 border-[#006a4f] pl-3 py-0.5 space-y-1">
                                                <p class="text-xs text-gray-800">
                                                    Exploitant : <span class="font-semibold">{{ $exploitant->nom }} {{ $exploitant->prenom }}</span>
                                                    @if ($exploitant->typePiece && $exploitant->typePiece !== 'aucune')
                                                        <span class="font-mono text-[11px] text-gray-500">({{ strtoupper($exploitant->typePiece) }} : {{ $exploitant->numeroPiece ?? 'Non renseigné' }})</span>
                                                    @endif
                                                </p>

                                                @if ($exploitation)
                                                    <p class="text-xs">
                                                        Type : <span class="font-medium text-gray-800">{{ ucfirst($exploitation->typeExploitation ?? '-') }}</span>
                                                        · Parcelles : <span class="font-medium text-gray-800">{{ $parcelles->count() }}</span>
                                                        · Superficie : <span class="font-semibold text-[#006a4f]">{{ number_format((float) $parcelles->sum('superficie'), 2) }} ha</span>
                                                    </p>
                                                @else
                                                    <p class="text-xs italic text-gray-400">Aucune exploitation déclarée.</p>
                                                @endif
                                            </div>
                                        @empty
                                            <p class="text-xs italic text-gray-400">Aucun exploitant renseigné dans ce ménage.</p>
                                        @endforelse
                                    </div>
                                @empty
                                    <p class="text-xs italic text-gray-400">Aucun ménage collecté sur ce recensement.</p>
                                @endforelse
                            </div>

                            {{-- ACTIONS SUR LA FICHE --}}
                            @if ($statut !== 'envoye' && ! $campagneCloturee)
                                <div class="flex flex-col gap-3 border-t border-gray-100 pt-3 lg:flex-row lg:items-center lg:justify-between">
                                    <button
                                        type="submit"
                                        form="form_valider_{{ $recensement->uid }}"
                                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#006a4f] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#156c52]"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        Valider la fiche
                                    </button>

                                    <div class="flex flex-col gap-2 sm:flex-row flex-1 max-w-xl">
                                        <input
                                            type="text"
                                            name="motifRejet"
                                            form="form_renvoyer_{{ $recensement->uid }}"
                                            placeholder="Motif de renvoi à l'agent..."
                                            required
                                            class="flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-900 placeholder:text-gray-400 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/15"
                                        >
                                        <button
                                            type="submit"
                                            form="form_renvoyer_{{ $recensement->uid }}"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100"
                                        >
                                            Renvoyer
                                        </button>
                                    </div>
                                </div>
                            @elseif ($statut === 'envoye')
                                <div class="border-t border-gray-100 pt-2">
                                    <p class="text-xs font-medium text-blue-700">
                                        Fiche transmise le {{ $recensement->dateEnvoi?->format('d/m/Y à H:i') ?? '—' }}
                                    </p>
                                </div>
                            @endif

                        </div>
                    @endforeach
                </div>

                <div id="aucun_resultat_recherche_fiches" class="hidden px-6 py-12 text-center">
                    <p class="text-sm font-semibold text-gray-900">Aucune fiche ne correspond à votre recherche</p>
                    <p class="mt-1 text-xs text-gray-500">Modifiez votre critère ou réinitialisez le filtre.</p>
                </div>

            @else

                <div class="px-6 py-14 text-center">
                    <p class="text-sm font-semibold text-gray-900">Aucune fiche enregistrée pour ce village</p>
                    <p class="mt-1 text-xs text-gray-500">
                        Les fiches soumises pour « {{ $nomVillageActif }} » apparaîtront ici.
                    </p>
                </div>

            @endif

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

            <div class="px-6 py-14 text-center">
                <p class="text-sm font-semibold text-gray-900">Aucun village sélectionné</p>
                <p class="mt-1 text-xs text-gray-500">Sélectionnez un village pour consulter les fiches à contrôler.</p>
            </div>

        @endif

    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputRecherche = document.getElementById('recherche_fiches_village');
        const btnReset = document.getElementById('btn_reset_recherche_fiches');
        const compteur = document.getElementById('compteur_recherche_fiches');
        const messageVide = document.getElementById('aucun_resultat_recherche_fiches');
        const fiches = Array.from(document.querySelectorAll('.fiche-recensement'));

        if (!inputRecherche || !fiches.length) return;

        function filtrerFiches() {
            const terme = inputRecherche.value.trim().toLowerCase();
            let visibles = 0;

            fiches.forEach(function (fiche) {
                const indexTexte = fiche.getAttribute('data-recherche') || '';
                const correspond = !terme || indexTexte.includes(terme);
                fiche.classList.toggle('hidden', !correspond);
                if (correspond) visibles++;
            });

            if (compteur) {
                compteur.textContent = visibles + ' fiche(s)';
            }
            if (btnReset) {
                btnReset.classList.toggle('hidden', !terme);
            }
            if (messageVide) {
                messageVide.classList.toggle('hidden', visibles > 0);
            }
        }

        inputRecherche.addEventListener('input', filtrerFiches);

        if (btnReset) {
            btnReset.addEventListener('click', function () {
                inputRecherche.value = '';
                filtrerFiches();
                inputRecherche.focus();
            });
        }
    });
</script>

@endsection