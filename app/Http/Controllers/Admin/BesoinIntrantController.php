<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BesoinIntrant;
use App\Models\CampagneRecensement;
use App\Models\Culture;
use App\Models\Intrant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BesoinIntrantController extends Controller
{
    private const STATUTS_RETENUS = ['termine', 'valide'];

    public function index(Request $request)
    {
        $prefectureId = $request->filled('prefecture_id') ? (int) $request->input('prefecture_id') : null;
        $campagneId   = $request->filled('campagne_id') ? (int) $request->input('campagne_id') : null;
        $table        = (new BesoinIntrant)->getTable();

        $filtrer = fn ($q) => $q
            ->whereIn(
                $table . '.culture_parcelle_id',
                $this->parcellesCultivees($prefectureId, $campagneId)->select('cp.idCultureParcelle')
            )
            // Filtre par culture
            ->when($request->filled('culture_id'), fn ($q) => $q->whereHas(
                'cultureParcelle',
                fn ($c) => $c->where('culture_id', $request->input('culture_id'))
            ))
            // Filtre par intrant
            ->when($request->filled('intrant_id'), fn ($q) => $q->where($table . '.intrant_id', $request->input('intrant_id')))
            // Filtre par village
            ->when($request->filled('village_id'), function ($q) use ($request) {
                $q->whereHas('cultureParcelle.parcelle.exploitation.exploitant.menage.recensement.maison', function ($m) use ($request) {
                    $m->where('village_id', $request->input('village_id'));
                });
            })
            // Filtre par producteur (nom ou prénom)
            ->when($request->filled('producteur'), function ($q) use ($request) {
                $terme = $request->input('producteur');
                $q->whereHas('cultureParcelle.parcelle.exploitation.exploitant', function ($ex) use ($terme) {
                    $ex->where('nom', 'like', "%{$terme}%")
                       ->orWhere('prenom', 'like', "%{$terme}%");
                });
            });

        $besoins = $filtrer(BesoinIntrant::with([
            'cultureParcelle.culture',
            'cultureParcelle.parcelle.exploitation.exploitant',
            'intrant',
            'agentEvaluateur',
        ]))->latest('dateEvaluation')->paginate(15)->withQueryString();

        // Consolidation par intrant et unité sur le périmètre filtré
        $totaux = $filtrer(BesoinIntrant::query())
            ->join('intrants as i', 'i.idIntrant', '=', $table . '.intrant_id')
            ->groupBy('i.idIntrant', 'i.nom', $table . '.unite')
            ->select(
                'i.nom',
                $table . '.unite',
                DB::raw('SUM(' . $table . '.quantitePrevue) as total'),
                DB::raw('COUNT(DISTINCT ' . $table . '.culture_parcelle_id) as parcelles')
            )
            ->orderBy('i.nom')
            ->get();

        // Villages et préfectures associés aux lignes affichées
        $culturesParcellesIds = $besoins->pluck('culture_parcelle_id');
        $infosGeo = $culturesParcellesIds->isNotEmpty()
            ? $this->parcellesCultivees($prefectureId, $campagneId)
                ->whereIn('cp.idCultureParcelle', $culturesParcellesIds)
                ->get(['cp.idCultureParcelle', 'v.nom as village_nom', 'pr.nom as prefecture_nom'])
                ->keyBy('idCultureParcelle')
            : collect();

        $prefectures = DB::table('prefectures')->orderBy('nom')->get();
        $intrants    = Intrant::orderBy('nom')->get();
        $cultures    = Culture::orderBy('nomCulture')->get();
        $campagnes   = CampagneRecensement::orderByDesc('dateFin')->get();

        $listeVillages = DB::table('villages')
            ->join('cantons', 'cantons.idCanton', '=', 'villages.canton_id')
            ->join('communes', 'communes.idCommune', '=', 'cantons.commune_id')
            ->when($prefectureId, fn ($q) => $q->where('communes.prefecture_id', $prefectureId))
            ->orderBy('villages.nom')
            ->get(['villages.idVillage', 'villages.nom']);

        return view('admin.besoins.index', compact(
            'besoins',
            'totaux',
            'infosGeo',
            'prefectures',
            'intrants',
            'cultures',
            'campagnes',
            'listeVillages'
        ));
    }

    private function parcellesCultivees(?int $prefectureId = null, ?int $campagneId = null)
    {
        return DB::table('cultures_parcelles as cp')
            ->join('parcelles as p', 'p.idParcelle', '=', 'cp.parcelle_id')
            ->join('exploitations as e', 'e.idExploitation', '=', 'p.exploitation_id')
            ->join('exploitants as x', 'x.idExploitant', '=', 'e.exploitant_id')
            ->join('menages as m', 'm.idMenage', '=', 'x.menage_id')
            ->join('recensements as r', 'r.idRecensement', '=', 'm.recensement_id')
            ->join('maisons as ma', 'ma.idMaison', '=', 'r.maison_id')
            ->join('villages as v', 'v.idVillage', '=', 'ma.village_id')
            ->join('cantons as ca', 'ca.idCanton', '=', 'v.canton_id')
            ->join('communes as co', 'co.idCommune', '=', 'ca.commune_id')
            ->join('prefectures as pr', 'pr.idPrefecture', '=', 'co.prefecture_id')
            ->where('p.statutParcelle', 'exploitee')
            ->whereIn('r.statut', self::STATUTS_RETENUS)
            ->when($prefectureId, fn ($q) => $q->where('co.prefecture_id', $prefectureId))
            ->when($campagneId, fn ($q) => $q->where('r.campagne_id', $campagneId));
    }
}