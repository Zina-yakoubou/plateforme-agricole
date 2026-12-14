<?php

namespace App\Http\Controllers;

use App\Models\Affectation;
use App\Models\CampagneRecensement;
use App\Models\Maison;
use App\Models\Prefecture;
use App\Models\Recensement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RecensementController extends Controller
{
    private const CONSULT_TERMINES = ['termine', 'valide', 'envoye'];

    /**
     * Vérifie que l'agent connecté appartient à l'équipe affectée
     * et que l'affectation est active.
     */
    private function verifierAccesAffectation(Affectation $affectation): void
    {
        $user = Auth::user();

        abort_unless(
            $affectation->statut === 'active',
            403,
            'Cette affectation n’est plus active.'
        );

        abort_unless(
            $affectation->equipe()
                ->whereHas('membres', function ($query) use ($user) {
                    $query->where('users.id', $user->id);
                })
                ->exists(),
            403,
            'Vous n’êtes pas membre de l’équipe affectée à cette zone.'
        );
    }

    /**
     * Vérifie l'accès de l'agent à un recensement donné.
     * En consultation ($exigerAffectationActive = false), l'accès reste
     * autorisé même si l'affectation n'est plus active ou si la fiche est clôturée.
     */
    private function verifierAccesRecensement(Recensement $recensement, bool $exigerAffectationActive = false): void
    {
        $user = Auth::user();

        $recensement->loadMissing(['affectation']);

        $appartientEquipe = $recensement->affectation
            && $recensement->affectation->equipe()
                ->whereHas('membres', function ($query) use ($user) {
                    $query->where('users.id', $user->id);
                })
                ->exists();

        $estAgentFiche = (int) $recensement->agent_id === (int) $user->id;

        abort_unless(
            $appartientEquipe || $estAgentFiche,
            403,
            'Vous n’avez pas accès à ce recensement.'
        );

        if ($exigerAffectationActive) {
            abort_unless(
                $recensement->affectation && $recensement->affectation->statut === 'active',
                403,
                'Cette affectation n’est plus active pour effectuer cette action.'
            );
        }
    }

    /**
     * Liste des recensements de l'agent connecté (ou historique d'une maison).
     */
    public function index(Request $request): View
    {
        $user   = Auth::user();
        $search = trim((string) $request->input('search', ''));

        $maison = null;
        if ($request->filled('maison_id')) {
            $maison = Maison::with('village')->findOrFail($request->input('maison_id'));
        }

        $recensements = Recensement::query()
            ->with([
                'campagne',
                'maison.village.canton.commune',
                'affectation.equipe',
            ])
            ->where('agent_id', $user->id)
            ->when($maison, function ($query) use ($maison) {
                $query->where('maison_id', $maison->idMaison);
            })
            ->when($request->filled('village'), function ($query) use ($request) {
                $query->whereHas('maison', function ($q) use ($request) {
                    $q->where('village_id', $request->input('village'));
                });
            })
            ->when($request->input('statut') === 'en_attente', function ($query) {
                $query->whereNotIn('statut', ['termine', 'valide', 'envoye']);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('maison', function ($m) use ($search) {
                        $m->where('numeroMaison', 'like', "%{$search}%")
                            ->orWhere('uid', 'like', "%{$search}%")
                            ->orWhere('adresse', 'like', "%{$search}%");
                    });

                    $q->orWhereHas('campagne', function ($c) use ($search) {
                        $c->where('libelle', 'like', "%{$search}%")
                            ->orWhere('codeCampagne', 'like', "%{$search}%");
                    });

                    $q->orWhere('statut', 'like', "%{$search}%");
                });
            })
            ->latest('idRecensement')
            ->paginate(15)
            ->withQueryString();

        return view('agent.recensements.index', compact('recensements', 'search', 'maison'));
    }

    /**
     * Affiche les maisons de la zone de collecte correspondant à une affectation.
     */
    public function zoneCollecte(Request $request, Affectation $affectation): View
    {
        $this->verifierAccesAffectation($affectation);

        $affectation->load([
            'campagne',
            'village.canton.commune.prefecture',
            'equipe.superviseur',
        ]);

        $search = trim((string) $request->input('search', ''));
        $filtre = $request->input('statut', 'tous');

        $campagneId = $affectation->campagne_id;
        $villageId  = $affectation->village_id;

        $maisonsQuery = Maison::query()
            ->where('village_id', $villageId)
            ->with([
                'recensements' => function ($query) use ($campagneId) {
                    $query->where('campagne_id', $campagneId)
                        ->with(['agent', 'campagne'])
                        ->latest('idRecensement');
                },
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('numeroMaison', 'like', "%{$search}%")
                        ->orWhere('uid', 'like', "%{$search}%")
                        ->orWhere('adresse', 'like', "%{$search}%");
                });
            });

        if ($filtre === 'a_recense') {
            $maisonsQuery->whereDoesntHave('recensements', function ($query) use ($campagneId) {
                $query->where('campagne_id', $campagneId);
            });
        } elseif ($filtre === 'en_cours') {
            $maisonsQuery->whereHas('recensements', function ($query) use ($campagneId) {
                $query->where('campagne_id', $campagneId)
                    ->whereIn('statut', ['brouillon', 'en_cours', 'a_corriger']);
            });
        } elseif ($filtre === 'termine') {
            $maisonsQuery->whereHas('recensements', function ($query) use ($campagneId) {
                $query->where('campagne_id', $campagneId)
                    ->whereIn('statut', ['termine', 'valide', 'envoye']);
            });
        }

        $maisons = $maisonsQuery
            ->orderBy('numeroMaison')
            ->paginate(20)
            ->withQueryString();

        $totalMaisons = Maison::query()
            ->where('village_id', $villageId)
            ->count();

        $recensementsCampagneBase = Recensement::query()
            ->where('campagne_id', $campagneId)
            ->whereHas('maison', function ($query) use ($villageId) {
                $query->where('village_id', $villageId);
            });

        $nombreRecensees  = (clone $recensementsCampagneBase)->count();
        $nombreEnCours    = (clone $recensementsCampagneBase)->whereIn('statut', ['brouillon', 'en_cours', 'a_corriger'])->count();
        $nombreTerminees  = (clone $recensementsCampagneBase)->whereIn('statut', ['termine', 'valide', 'envoye'])->count();
        $nombreARecenser  = max(0, $totalMaisons - $nombreRecensees);
        $pourcentage      = $totalMaisons > 0 ? round(($nombreRecensees / $totalMaisons) * 100) : 0;

        return view('agent.recensements.zone', compact(
            'affectation',
            'maisons',
            'search',
            'filtre',
            'totalMaisons',
            'nombreRecensees',
            'nombreEnCours',
            'nombreTerminees',
            'nombreARecenser',
            'pourcentage'
        ));
    }

    /**
     * Crée ou reprend le recensement d'une maison existante pour la campagne de l'affectation.
     */
    // public function commencer(Affectation $affectation, Maison $maison)
    // {
    //     $this->verifierAccesAffectation($affectation);

    //     abort_unless(
    //         (int) $maison->village_id === (int) $affectation->village_id,
    //         403,
    //         'Cette maison ne se trouve pas dans votre zone de collecte.'
    //     );

    //     $recensement = Recensement::query()
    //         ->where('campagne_id', $affectation->campagne_id)
    //         ->where('maison_id', $maison->idMaison)
    //         ->first();

    //     if ($recensement) {
    //         abort_unless(
    //             (int) $recensement->affectation_id === (int) $affectation->idAffectation,
    //             403,
    //             'Cette maison possède déjà un recensement pour cette campagne dans une autre affectation.'
    //         );

    //         if (in_array($recensement->statut, ['valide', 'envoye'], true)) {
    //             return redirect()
    //                 ->route('agent.recensements.show', $recensement)
    //                 ->with('info', 'Ce recensement est déjà validé ou transmis.');
    //         }

    //         return redirect()
    //             ->route('agent.recensements.show', $recensement)
    //             ->with('info', 'Le recensement existant a été repris.');
    //     }

    //     $recensement = Recensement::create([
    //         'uid'                      => (string) Str::uuid(),
    //         'campagne_id'              => $affectation->campagne_id,
    //         'affectation_id'           => $affectation->idAffectation,
    //         'agent_id'                 => Auth::id(),
    //         'maison_id'                => $maison->idMaison,
    //         'statut'                   => 'brouillon',
    //         'dateDebut'                => null,
    //         'dateDerniereModification' => now(),
    //     ]);

    //     return redirect()
    //         ->route('agent.recensements.show', $recensement)
    //         ->with('success', 'Le recensement a été créé. Vous pouvez maintenant commencer la collecte.');
    // }


    /**
     * Crée ou reprend le recensement d'une maison existante pour la campagne de l'affectation.
     */
    public function commencer(Affectation $affectation, Maison $maison)
    {
        $this->verifierAccesAffectation($affectation);

        $affectation->loadMissing('campagne');
        if ($affectation->campagne && $affectation->campagne->statut !== 'active') {
            return redirect()
                ->route('agent.recensements.index', ['maison_id' => $maison->idMaison])
                ->with('info', 'La campagne est clôturée : seule la consultation est disponible.');
        }

        abort_unless(
            (int) $maison->village_id === (int) $affectation->village_id,
            403,
            'Cette maison ne se trouve pas dans votre zone de collecte.'
        );

        $recensement = Recensement::query()
            ->where('campagne_id', $affectation->campagne_id)
            ->where('maison_id', $maison->idMaison)
            ->first();

        if ($recensement) {
            abort_unless(
                (int) $recensement->affectation_id === (int) $affectation->idAffectation,
                403,
                'Cette maison possède déjà un recensement pour cette campagne dans une autre affectation.'
            );

            if (in_array($recensement->statut, ['valide', 'envoye'], true)) {
                return redirect()
                    ->route('agent.recensements.show', $recensement)
                    ->with('info', 'Ce recensement est validé par le superviseur : consultation uniquement.');
            }

            return redirect()
                ->route('agent.recensements.show', $recensement)
                ->with('info', 'Le recensement existant a été repris.');
        }

        $recensement = Recensement::create([
            'uid'                      => (string) Str::uuid(),
            'campagne_id'              => $affectation->campagne_id,
            'affectation_id'           => $affectation->idAffectation,
            'agent_id'                 => Auth::id(),
            'maison_id'                => $maison->idMaison,
            'statut'                   => 'brouillon',
            'dateDebut'                => null,
            'dateDerniereModification' => now(),
        ]);

        return redirect()
            ->route('agent.recensements.show', $recensement)
            ->with('success', 'Le recensement a été créé. Vous pouvez maintenant commencer la collecte.');
    }

    /**
     * Tableau de bord / consultation du recensement (toujours accessible en lecture).
     */
    public function show(Recensement $recensement): View
    {
        $recensement->load([
            'campagne',
            'maison.village',
            'agent',
            'menages',
        ]);

        $this->verifierAccesRecensement($recensement, false);

        return view('agent.recensements.show', compact('recensement'));
    }

    public function mettreEnCours(Recensement $recensement)
    {
        $this->verifierAccesRecensement($recensement, true);

        abort_if(in_array($recensement->statut, ['valide', 'envoye'], true), 403, 'Ce recensement ne peut plus être modifié.');
        abort_if($recensement->statut === 'termine', 422, 'Ce recensement est déjà terminé.');

        if ($recensement->statut === 'brouillon') {
            $recensement->statut    = 'en_cours';
            $recensement->dateDebut = $recensement->dateDebut ?? now();
        }

        $recensement->dateDerniereModification = now();
        $recensement->save();

        return redirect()
            ->route('agent.recensements.show', $recensement)
            ->with('success', 'Le recensement est maintenant en cours.');
    }

    /**
     * Termine le recensement.
     */
    public function terminer(Recensement $recensement)
    {
        $this->verifierAccesRecensement($recensement, true);

        abort_if(in_array($recensement->statut, ['valide', 'envoye'], true), 403, 'Ce recensement ne peut plus être modifié.');
        abort_if($recensement->statut === 'termine', 422, 'Ce recensement est déjà terminé.');

        $recensement->update([
            'statut'                   => 'termine',
            'dateTerminaison'          => now(),
            'dateDerniereModification' => now(),
        ]);

        return redirect()
            ->route('agent.recensements.show', $recensement)
            ->with('success', 'Le recensement a été terminé avec succès.');
    }

    public function demarrer(Affectation $affectation): View
    {
        $this->verifierAccesAffectation($affectation);

        $affectation->load([
            'campagne',
            'equipe.superviseur',
            'village.canton.commune.prefecture',
        ]);

        $maisons = Maison::query()
            ->where('village_id', $affectation->village_id)
            ->with([
                'recensements' => function ($query) use ($affectation) {
                    $query
                        ->where('campagne_id', $affectation->campagne_id)
                        ->withCount('menages');
                },
            ])
            ->orderBy('numeroMaison')
            ->paginate(15);

        return view(
            'agent.recensements.demarrer',
            compact('affectation', 'maisons')
        );
    }

    /**
     * Clôturer globalement le recensement de la maison.
     */
    public function cloturerMaison(Request $request, Recensement $recensement)
    {
        $this->verifierAccesRecensement($recensement, true);

        if (! $recensement->estModifiable()) {
            return back()->with('error', 'Ce recensement est déjà clôturé.');
        }

        if ($recensement->menages()->count() === 0) {
            return back()->with('error', 'Impossible de clôturer : aucun ménage n\'est enregistré pour cette maison.');
        }

        foreach ($recensement->menages as $menage) {
            if ($menage->exploitants()->count() === 0) {
                return back()->with('error', 'Impossible de clôturer : au moins un ménage ne contient aucun exploitant agricole.');
            }
        }

        $recensement->update([
            'statut'                   => 'termine',
            'dateTerminaison'          => now(),
            'dateDerniereModification' => now(),
        ]);

        return redirect()
            ->route('agent.recensements.index', ['maison_id' => $recensement->maison_id])
            ->with('success', 'La collecte pour cette maison a été clôturée et transmise avec succès.');
    }

    public function cloturer(Recensement $recensement)
    {
        $this->verifierAccesRecensement($recensement, true);

        if (! $recensement->estModifiable()) {
            return redirect()->back()->with('error', 'Ce recensement est déjà clôturé.');
        }

        $recensement->update([
            'statut'                   => 'termine',
            'dateTerminaison'          => now(),
            'dateDerniereModification' => now(),
        ]);

        return redirect()
            ->route('agent.recensements.show', $recensement)
            ->with('success', 'Le recensement de cette maison a été clôturé avec succès et verrouillé en mode consultation.');
    }

    public function incomplets(Request $request): View
    {
        $user   = Auth::user();
        $search = trim((string) $request->input('search', ''));

        $villages = Recensement::query()
            ->with(['campagne', 'maison.village', 'affectation'])
            ->where('agent_id', $user->id)
            ->whereHas('affectation', fn ($q) => $q->where('statut', 'active'))
            ->get()
            ->filter(fn ($r) => $r->maison && $r->maison->village && $r->affectation)
            ->groupBy(fn ($r) => $r->affectation->getKey())
            ->map(function ($items) {
                $premier  = $items->first();
                $termines = $items->whereIn('statut', ['termine', 'valide', 'envoye'])->count();
                $total    = $items->count();

                return (object) [
                    'affectation' => $premier->affectation,
                    'village'     => $premier->maison->village,
                    'campagne'    => $premier->campagne,
                    'recenses'    => $total,
                    'termines'    => $termines,
                    'en_cours'    => $total - $termines,
                    'pct_term'    => $total > 0 ? round($termines / $total * 100) : 0,
                    'activite'    => $items->max('dateDerniereModification'),
                ];
            })
            ->when($search !== '', fn ($c) => $c->filter(
                fn ($v) => str_contains(mb_strtolower($v->village->nom), mb_strtolower($search))
            ))
            ->sortBy([['en_cours', 'desc'], ['activite', 'asc']])
            ->values();

        return view('agent.recensements.incomplets', compact('villages', 'search'));
    }

    /* ================= CONSULTATION ADMIN / DPA ================= */

    /* ================= CONSULTATION ADMIN / DPA ================= */

    public function consultationIndex(Request $request): View
    {
        $user    = Auth::user();
        $prefixe = $this->consultPrefixe($request);
        $this->consultAutoriser($user, $prefixe);

        $perimetre = $this->consultPerimetre($user, $prefixe);
        $baseFiltre = $this->consultFiltres(clone $perimetre, $request, $prefixe);

        $parStatut = (clone $baseFiltre)->reorder()
            ->selectRaw('statut, COUNT(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $total    = (int) $parStatut->sum();
        $termines = (int) collect(self::CONSULT_TERMINES)->sum(fn ($s) => $parStatut[$s] ?? 0);

        $stats = [
            'total'      => $total,
            'incomplets' => $total - $termines,
            'termines'   => $termines,
            'valides'    => (int) ($parStatut['valide'] ?? 0),
        ];

        $recensements = (clone $baseFiltre)
            ->when($request->filled('statut'), function ($q) use ($request) {
                $request->statut === 'incomplets'
                    ? $q->whereNotIn('statut', self::CONSULT_TERMINES)
                    : $q->where('statut', $request->statut);
            })
            ->latest('idRecensement')
            ->paginate(20)
            ->withQueryString();

        $campagnes   = CampagneRecensement::orderByDesc('idCampagne')->get();
        $agents      = User::whereIn('id', (clone $perimetre)->reorder()->distinct()->pluck('agent_id'))
            ->orderBy('name')->get(['id', 'name']);
        $prefectures = $prefixe === 'admin' ? Prefecture::orderBy('nom')->get() : collect();

        $prefectureId  = $prefixe === 'dpa' ? $this->consultPrefectureId($user) : null;
        $prefectureNom = $prefectureId
            ? Prefecture::where('idPrefecture', $prefectureId)->value('nom')
            : null;

        return view('consultation.recensements.index', compact(
            'recensements', 'stats', 'campagnes', 'agents', 'prefectures', 'prefixe', 'prefectureNom'
        ));
    }

    public function consultationShow(Request $request, Recensement $recensement): View
    {
        $user    = Auth::user();
        $prefixe = $this->consultPrefixe($request);
        $this->consultAutoriser($user, $prefixe);

        $recensement->load(['campagne', 'maison.village.canton.commune', 'affectation', 'agent']);

        if ($prefixe === 'dpa') {
            $prefectureId = $recensement->maison?->village?->canton?->commune?->prefecture_id;
            abort_unless(
                $prefectureId !== null && (int) $prefectureId === $this->consultPrefectureId($user),
                403,
                "Ce recensement n'appartient pas à votre préfecture."
            );
        }

        return view('consultation.recensements.show', compact('recensement', 'prefixe'));
    }

    private function consultPrefixe(Request $request): string
    {
        return $request->routeIs('dpa.*') ? 'dpa' : 'admin';
    }

    private function consultAutoriser($user, string $prefixe): void
    {
        if (! $user) {
            abort(403);
        }

        if ($prefixe === 'admin') {
            abort_unless(method_exists($user, 'isAdmin') && $user->isAdmin(), 403);
            return;
        }

        abort_unless(method_exists($user, 'isDpa') && $user->isDpa(), 403);
        abort_if(
            $this->consultPrefectureId($user) === null,
            403,
            "Aucune préfecture n'est associée à votre compte."
        );
    }

    private function consultPerimetre($user, string $prefixe): Builder
    {
        $q = Recensement::query()->with([
            'campagne', 'maison.village.canton.commune', 'affectation', 'agent',
        ]);

        if ($prefixe === 'dpa') {
            $prefectureId = $this->consultPrefectureId($user);

            $q->whereHas('maison.village.canton.commune',
                fn ($c) => $c->where('prefecture_id', $prefectureId));
        }

        return $q;
    }

    private function consultFiltres(Builder $q, Request $request, string $prefixe): Builder
    {
        $search = trim((string) $request->input('search', ''));

        return $q
            ->when($prefixe === 'admin' && $request->filled('prefecture'), fn ($q) =>
                $q->whereHas('maison.village.canton.commune',
                    fn ($c) => $c->where('prefecture_id', $request->prefecture)))
            ->when($request->filled('campagne'), fn ($q) => $q->where('campagne_id', $request->campagne))
            ->when($request->filled('agent'), fn ($q) => $q->where('agent_id', $request->agent))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->whereHas('maison', fn ($m) => $m
                            ->where('numeroMaison', 'like', "%{$search}%")
                            ->orWhere('uid', 'like', "%{$search}%")
                            ->orWhere('adresse', 'like', "%{$search}%"))
                        ->orWhereHas('campagne', fn ($c) => $c
                            ->where('libelle', 'like', "%{$search}%")
                            ->orWhere('codeCampagne', 'like', "%{$search}%"))
                        ->orWhereHas('agent', fn ($a) => $a->where('name', 'like', "%{$search}%"));
                });
            });
    }

    /**
     * Préfecture active du DPA, lue dans la table rattachements_prefecture.
     */
    private function consultPrefectureId($user): ?int
    {
        if (! $user) {
            return null;
        }

        $aujourdhui = now()->toDateString();

        $id = DB::table('rattachements_prefecture')
            ->where('user_id', $user->id)
            ->where('statut', 'actif')
            ->where(function ($q) use ($aujourdhui) {
                $q->whereNull('dateDebut')->orWhere('dateDebut', '<=', $aujourdhui);
            })
            ->where(function ($q) use ($aujourdhui) {
                $q->whereNull('dateFin')->orWhere('dateFin', '>=', $aujourdhui);
            })
            ->orderByDesc('id')
            ->value('prefecture_id');

        return $id ? (int) $id : null;
    }

    public function resoumettre(Recensement $recensement)
    {
        $this->verifierAccesRecensement($recensement, true);

        abort_if(in_array($recensement->statut, ['valide', 'envoye'], true), 403, 'Cette fiche ne peut plus être modifiée.');
        abort_unless($recensement->statut === 'a_corriger', 422, 'Seule une fiche marquée à corriger peut être resoumise.');

        if ($recensement->menages()->count() === 0) {
            return back()->with('error', 'Impossible de soumettre : aucun ménage n\'est enregistré pour cette maison.');
        }

        foreach ($recensement->menages as $menage) {
            if ($menage->exploitants()->count() === 0) {
                return back()->with('error', 'Impossible de soumettre : chaque ménage doit contenir au moins un exploitant.');
            }
        }

        $recensement->update([
            'statut'                   => 'termine',
            'dateTerminaison'          => now(),
            'dateDerniereModification' => now(),
        ]);

        return redirect()
            ->route('agent.recensements.show', $recensement)
            ->with('success', 'La fiche corrigée a été soumise au superviseur pour contrôle qualité.');
    }

    //    public function aSoumettre(Request $request): View
    // {
    //     $user = Auth::user();

    //     $prefectureId = $this->consultPrefectureId($user)
    //         ?? $this->prefectureIdAgent($user);

    //     $fiches = Recensement::query()
    //         ->with([
    //             'campagne',
    //             'maison.village.canton.commune.prefecture',
    //             'affectation.equipe.superviseur',
    //         ])
    //         ->where('agent_id', $user->id)
    //         ->where('statut', 'pret_a_soumettre') // Exclut 'termine' (données seeder), 'envoye', 'valide', 'a_corriger'
    //         ->whereNotIn('statut', ['termine', 'terminé', 'envoye', 'valide', 'validee', 'a_corriger'])
    //         ->when($prefectureId, function ($q) use ($prefectureId) {
    //             $q->whereHas('maison.village.canton.commune', function ($geo) use ($prefectureId) {
    //                 $geo->where('prefecture_id', $prefectureId);
    //             });
    //         })
    //         ->latest('idRecensement')
    //         ->get();

    //     $recensementsParVillage = $fiches->groupBy(function ($fiche) {
    //         $prefId = $fiche->maison?->village?->canton?->commune?->prefecture_id ?? 0;
    //         $vilId  = $fiche->maison?->village_id ?? 0;

    //         return $prefId . '_' . $vilId;
    //     });

    //     return view('agent.recensements.a-soumettre', compact('recensementsParVillage', 'prefectureId'));
    // }

        public function aSoumettre(Request $request): View
    {
        $user = Auth::user();

        // 1. Fiches prêtes à soumettre (brouillon/en_cours/termine/pret_a_soumettre) regroupées par village
        $recensements = Recensement::query()
            ->where('agent_id', $user->id)
            ->whereIn('statut', ['pret_a_soumettre', 'termine', 'en_cours'])
            ->with([
                'campagne',
                'maison.village.canton.commune.prefecture',
            ])
            ->latest('idRecensement')
            ->get();

        $recensementsParVillage = $recensements->groupBy(function ($fiche) {
            $village = $fiche->maison?->village?->nom ?? 'Village non renseigné';
            $pref    = $fiche->maison?->village?->canton?->commune?->prefecture?->nom ?? 'Préfecture';
            return $pref . ' - ' . $village;
        });

        // 2. Fiches déjà transmises au superviseur (valide, a_corriger, envoye ou avec dateValidation/dateEnvoi)
        $fichesTransmises = Recensement::query()
            ->where('agent_id', $user->id)
            ->whereIn('statut', ['valide', 'a_corriger', 'envoye', 'soumis'])
            ->with([
                'campagne',
                'maison.village.canton.commune.prefecture',
            ])
            ->latest('dateDerniereModification')
            ->get();

        return view('agent.recensements.a-soumettre', compact(
            'recensementsParVillage',
            'fichesTransmises'
        ));
    }

    public function soumettreLot(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'prefecture_id'     => ['required', 'integer'],
            'village_id'        => ['required', 'integer'],
            'recensement_ids'   => ['required', 'array', 'min:1'],
            'recensement_ids.*' => ['integer', 'exists:recensements,idRecensement'],
        ]);

        $prefectureUserId = $this->consultPrefectureId($user)
            ?? $this->prefectureIdAgent($user);

        if ($prefectureUserId && (int) $validated['prefecture_id'] !== (int) $prefectureUserId) {
            return back()->with('error', 'Vous ne pouvez soumettre que des recensements de votre préfecture.');
        }

        $fiches = Recensement::query()
            ->with(['maison.village.canton.commune'])
            ->whereIn('idRecensement', $validated['recensement_ids'])
            ->where('agent_id', $user->id)
            ->where('statut', 'pret_a_soumettre')
            ->whereNotIn('statut', ['termine', 'terminé', 'envoye', 'valide', 'validee', 'a_corriger'])
            ->get();

        if ($fiches->isEmpty() || $fiches->count() !== count($validated['recensement_ids'])) {
            return back()->with('error', 'Sélection invalide ou fiches non éligibles à la soumission.');
        }

        $toutesMemeZone = $fiches->every(function ($fiche) use ($validated) {
            $vilId  = (int) ($fiche->maison?->village_id ?? 0);
            $prefId = (int) ($fiche->maison?->village?->canton?->commune?->prefecture_id ?? 0);

            return $vilId === (int) $validated['village_id']
                && $prefId === (int) $validated['prefecture_id'];
        });

        if (! $toutesMemeZone) {
            return back()->with('error', 'Toutes les fiches d’un envoi doivent appartenir au même village et à la même préfecture.');
        }

        // L'agent transmet au superviseur ('envoye'), jamais 'valide'
        Recensement::whereIn('idRecensement', $fiches->pluck('idRecensement'))->update([
            'statut'                   => 'envoye',
            'dateDerniereModification' => now(),
        ]);

        return redirect()
            ->route('agent.recensements.a-soumettre')
            ->with('success', $fiches->count() . ' fiche(s) transmise(s) au superviseur pour vérification (non validée tant que le superviseur n’a pas validé).');
    }

   

    private function prefectureIdAgent(User $user): ?int
    {
        $recensement = Recensement::query()
            ->with('maison.village.canton.commune')
            ->where('agent_id', $user->id)
            ->whereHas('maison.village.canton.commune')
            ->latest('idRecensement')
            ->first();

        $id = $recensement?->maison?->village?->canton?->commune?->prefecture_id;

        return $id ? (int) $id : null;
    }
}