@extends('layouts.app')

@section('title', 'À soumettre au superviseur')

@section('content')
<div class="space-y-8">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Recensements à soumettre</h1>
            {{-- <p class="text-sm text-gray-500">
                Regroupés par village. L’envoi transmet au superviseur pour contrôle : seul le superviseur peut valider.
            </p> --}}
        </div>

        <a
            href="{{ route('agent.recensements.index') }}"
            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition"
        >
            Mes recensements
        </a>
    </div>

    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
        <strong>Règle de validation :</strong> Les éléments identifiés et soumis par l’agent ne sont pas validés par l’agent. Ils passent à la vérification du superviseur, et le statut devient <strong>validé</strong> uniquement après validation du superviseur.
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- SECTION 1 : FICHES PRÊTES À SOUMETTRE --}}
    <div class="space-y-6">
        <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
            <span class="inline-block w-2.5 h-2.5 rounded-full bg-amber-500"></span>
            Fiches en attente de soumission
        </h2>

        @forelse($recensementsParVillage as $cleGroupe => $fichesVillage)
            @php
                $premiere      = $fichesVillage->first();
                $village       = $premiere->maison?->village;
                $prefecture    = $village?->canton?->commune?->prefecture;
                $villageNom    = $village?->nom ?? 'Village non renseigné';
                $prefectureNom = $prefecture?->nom ?? 'Préfecture';
                $prefectureId  = $village?->canton?->commune?->prefecture_id ?? 0;
                $villageId     = $premiere->maison?->village_id ?? 0;
                $slug          = \Illuminate\Support\Str::slug($cleGroupe);
            @endphp

            <form
                action="{{ route('agent.recensements.soumettre-lot') }}"
                method="POST"
                class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden"
            >
                @csrf
                <input type="hidden" name="prefecture_id" value="{{ $prefectureId }}">
                <input type="hidden" name="village_id" value="{{ $villageId }}">

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between bg-gray-50 px-5 py-4 border-b border-gray-200">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <span>Préfecture : {{ $prefectureNom }}</span>
                            <span>•</span>
                            <span class="text-green-700">Village : {{ $villageNom }}</span>
                        </div>

                        <h3 class="text-base font-bold text-gray-900 mt-1">
                            {{ $villageNom }}
                            <span class="ml-2 inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                {{ $fichesVillage->count() }} à envoyer
                            </span>
                        </h3>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                onchange="toggleVillage('{{ $slug }}', this.checked)"
                                class="h-4 w-4 rounded border-gray-300 text-green-700 focus:ring-green-600"
                            >
                            Tout cocher ({{ $villageNom }})
                        </label>

                        <button
                            type="submit"
                            onclick="return confirm('Transmettre les fiches cochées de {{ addslashes($villageNom) }} au superviseur pour vérification ?');"
                            class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-4 py-2 text-xs font-semibold text-white hover:bg-green-800 transition shadow-sm"
                        >
                            Envoyer ce village
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-white border-b text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3 w-10"></th>
                                <th class="px-4 py-3">N°</th>
                                <th class="px-4 py-3">Campagne</th>
                                <th class="px-4 py-3">Maison</th>
                                <th class="px-4 py-3">État</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($fichesVillage as $fiche)
                                @php
                                    $showUrl = route('agent.recensements.show', $fiche);
                                @endphp
                                <tr
                                    data-href="{{ $showUrl }}"
                                    class="cursor-pointer hover:bg-green-50/30 transition"
                                >
                                    <td class="px-4 py-3" onclick="event.stopPropagation()">
                                        <input
                                            type="checkbox"
                                            name="recensement_ids[]"
                                            value="{{ $fiche->idRecensement }}"
                                            class="cb-village-{{ $slug }} h-4 w-4 rounded border-gray-300 text-green-700 focus:ring-green-600"
                                        >
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-900">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ $fiche->campagne?->libelle ?? $fiche->campagne?->codeCampagne ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-800">
                                        Maison {{ $fiche->maison?->numeroMaison ?? $fiche->maison?->uid ?? ('#' . $fiche->maison_id) }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">
                                            Prêt à transmettre
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right" onclick="event.stopPropagation()">
                                        <a
                                            href="{{ $showUrl }}"
                                            class="text-xs font-semibold text-gray-700 hover:text-green-700"
                                        >
                                            Voir
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500">
                Aucun nouveau recensement en attente de soumission pour le moment.
            </div>
        @endforelse
    </div>

    {{-- SECTION 2 : FICHES DÉJÀ TRANSMISES (HISTORIQUE ET SUIVI) --}}
    @if(isset($fichesTransmises) && $fichesTransmises->isNotEmpty())
        <div class="space-y-4 pt-4 border-t border-gray-200">
            <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <span class="inline-block w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                Fiches déjà transmises au superviseur
            </h2>

            <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 border-b text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3">N°</th>
                                <th class="px-4 py-3">Village</th>
                                <th class="px-4 py-3">Maison</th>
                                <th class="px-4 py-3">Statut de validation</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($fichesTransmises as $fiche)
                                @php
                                    $showUrl = route('agent.recensements.show', $fiche);
                                @endphp
                                <tr
                                    data-href="{{ $showUrl }}"
                                    class="cursor-pointer hover:bg-gray-50 transition"
                                >
                                    <td class="px-4 py-3 font-medium text-gray-900">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-gray-800">
                                        {{ $fiche->maison?->village?->nom ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        Maison {{ $fiche->maison?->numeroMaison ?? '#' . $fiche->maison_id }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($fiche->statut === 'valide')
                                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 border border-emerald-200">
                                                ✓ Validé par superviseur
                                            </span>
                                        @elseif($fiche->statut === 'a_corriger')
                                            <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800 border border-red-200">
                                                ⚠ À corriger (Voir motif)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-semibold text-blue-800 border border-blue-200">
                                                ➔ Transmis (En cours de vérification)
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right" onclick="event.stopPropagation()">
                                        <a
                                            href="{{ $showUrl }}"
                                            class="text-xs font-semibold text-blue-700 hover:text-blue-900"
                                        >
                                            Consulter
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

</div>

<script>
    function toggleVillage(slug, checked) {
        document.querySelectorAll('.cb-village-' + slug).forEach((cb) => {
            cb.checked = checked;
        });
    }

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