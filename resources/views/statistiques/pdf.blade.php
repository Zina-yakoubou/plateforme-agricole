<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Rapport statistique</title>
<style>
    @page { margin: 16mm 14mm 18mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #212529; }
    table { width: 100%; border-collapse: collapse; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    h1 { font-size: 15px; color: #006a4f; text-align: center; margin: 14px 0 4px; text-transform: uppercase; }
    h2 { font-size: 11px; color: #006a4f; border-bottom: 1.5px solid #006a4f; padding-bottom: 3px; margin: 16px 0 7px; page-break-after: avoid; }
    .data th { background: #006a4f; color: #fff; padding: 5px; text-align: left; }
    .data td { border-bottom: 1px solid #d9ebe5; padding: 5px; }
    .num { text-align: right; }
    .kpi td { border: 1px solid #d9ebe5; background: #f3faf7; padding: 7px; text-align: center; width: 25%; }
    .kpi b { display: block; font-size: 14px; color: #006a4f; }
    .bar { width: 60px; height: 5px; background: #e5e7eb; }
    .bar div { height: 5px; background: #006a4f; }
    .footer { position: fixed; bottom: -11mm; left: 0; right: 0; font-size: 8px; color: #6b7280; text-align: right; }
    .footer span:after { content: counter(page); }
</style>
</head>
<body>
@php
    $estDpa = isset($prefecture);
    $lignes = $estDpa ? $communes : $prefectures;
    $date = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '—';

    $indicateurs = $estDpa
        ? ['Équipes' => $nombreEquipes, 'Superviseurs' => $nombreSuperviseurs, 'Agents recenseurs' => $nombreAgents, 'Villages' => $nombreVillages]
        : ['Préfectures' => $nombrePrefectures, 'Équipes' => $nombreEquipes, 'Agents recenseurs' => $nombreAgents, 'Villages' => $nombreVillages];

    $indicateurs += [
        'Villages affectés' => $villagesAffectes,
        'Affectations actives' => $affectationsActives,
        'Affectations annulées' => $affectationsAnnulees,
        'Couverture des villages' => $progression . ' %',
    ];
@endphp

<div class="footer">Édité le {{ now()->format('d/m/Y à H:i') }} — Page <span></span></div>

<table>
    <tr>
        <td style="width:55%">Ministère chargé de l’Agriculture<br>
            @if($estDpa) Direction préfectorale de l’Agriculture de {{ $prefecture->nom }} @endif
        </td>
        <td style="text-align:right"><strong>RÉPUBLIQUE TOGOLAISE</strong><br>Travail – Liberté – Patrie</td>
    </tr>
</table>

<h1>Rapport statistique du recensement agricole</h1>
<p style="text-align:center">
    {{ $estDpa ? 'Préfecture de ' . $prefecture->nom : 'Synthèse nationale' }}
    @if($campagne)
        <br><strong>{{ $campagne->libelle }}</strong>
        (du {{ $date($campagne->dateDebut) }} au {{ $date($campagne->dateFin) }})
    @endif
</p>

@if($estDpa && $campagne)
    <p style="text-align:justify">
        Pour la campagne « {{ $campagne->libelle }} », {{ $villagesAffectes }} village(s) sur {{ $nombreVillages }}
        de la préfecture de {{ $prefecture->nom }} ont fait l’objet d’au moins une affectation,
        soit une couverture de {{ $progression }} %. Il reste {{ $villagesNonAffectes }} village(s) sans affectation.
    </p>
@endif

<h2>1. Indicateurs clés</h2>
<table class="kpi">
    @foreach(array_chunk($indicateurs, 4, true) as $rangee)
        <tr>
            @foreach($rangee as $libelle => $valeur)
                <td><b>{{ $valeur }}</b>{{ $libelle }}</td>
            @endforeach
        </tr>
    @endforeach
</table>

<h2>2. Détail par {{ $estDpa ? 'commune' : 'préfecture' }}</h2>
<table class="data">
    <thead>
        <tr>
            <th>{{ $estDpa ? 'Commune' : 'Préfecture' }}</th>
            @unless($estDpa) <th class="num">Équipes</th> @endunless
            <th class="num">Villages</th>
            <th class="num">Affectés</th>
            <th class="num">Non affectés</th>
            <th class="num">Affectations</th>
            <th class="num">Couverture</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        @forelse($lignes as $ligne)
            <tr>
                <td>{{ $ligne['nom'] }}</td>
                @unless($estDpa) <td class="num">{{ $ligne['equipes'] }}</td> @endunless
                <td class="num">{{ $ligne['villages'] }}</td>
                <td class="num">{{ $ligne['villages_affectes'] }}</td>
                <td class="num">{{ $ligne['villages_non_affectes'] }}</td>
                <td class="num">{{ $ligne['affectations'] }}</td>
                <td class="num">{{ $ligne['progression'] }} %</td>
                <td><div class="bar"><div style="width: {{ $ligne['progression'] }}%"></div></div></td>
            </tr>
        @empty
            <tr><td colspan="8">Aucune donnée disponible.</td></tr>
        @endforelse
    </tbody>
</table>

<h2>3. Historique des campagnes</h2>
<table class="data">
    <thead>
        <tr><th>Campagne</th><th>Statut</th><th>Début</th><th>Fin</th><th class="num">Villages affectés</th><th class="num">Couverture</th></tr>
    </thead>
    <tbody>
        @forelse($historique as $item)
            <tr>
                <td>{{ $item['libelle'] }}</td>
                <td>{{ ['active' => 'Active', 'cloturee' => 'Clôturée', 'archivee' => 'Archivée'][$item['statut']] ?? ucfirst($item['statut']) }}</td>
                <td>{{ $date($item['dateDebut']) }}</td>
                <td>{{ $date($item['dateFin']) }}</td>
                <td class="num">{{ $item['villages_affectes'] }}</td>
                <td class="num">{{ $item['progression'] }} %</td>
            </tr>
        @empty
            <tr><td colspan="6">Aucune campagne.</td></tr>
        @endforelse
    </tbody>
</table>

@if($estDpa)
    <h2>4. Difficultés rencontrées</h2>
    <p>{!! nl2br(e($difficultes ?? 'Aucune difficulté signalée.')) !!}</p>

    <h2>5. Recommandations</h2>
    <p>{!! nl2br(e($recommandations ?? 'Aucune recommandation formulée.')) !!}</p>
@endif

<table style="margin-top:30px; page-break-inside:avoid">
    <tr>
        <td style="width:60%"></td>
        <td style="text-align:center">
            Fait à ____________, le ____________<br><br>
            <strong>{{ $estDpa ? 'Le Directeur préfectoral de l’Agriculture' : 'Le responsable' }}</strong>
            <br><br><br><br>Signature et cachet
        </td>
    </tr>
</table>
</body>
</html>