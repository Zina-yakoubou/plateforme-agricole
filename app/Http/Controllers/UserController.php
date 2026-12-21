<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Prefecture;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /** Rôles que chaque acteur a le droit de créer. */
    private const ROLES_CREABLES = [
        'Administrateur' => ['DPA', 'Superviseur'],
        'DPA'            => ['Agent'],
    ];

    private function rolesCreables(User $user): array
    {
        foreach (self::ROLES_CREABLES as $roleConnecte => $roles) {
            if ($user->hasRole($roleConnecte)) {
                return $roles;
            }
        }

        return [];
    }

    /**
     * LISTE DES UTILISATEURS
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');

        $users = User::with([
            'roles',
            'rattachementPrefectureActif.prefecture',
        ])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('telephone', 'like', "%{$search}%")
                        ->orWhereHas('roles', function ($roleQuery) use ($search) {
                            $roleQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $roles = Role::orderBy('name')->get();

        return view('users.index', compact('users', 'roles', 'search'));
    }

    /**
     * FORMULAIRE DE CRÉATION
     *
     * Administrateur : DPA, Superviseur
     * DPA            : Agent
     */
    public function create(Request $request): View
    {
        $autorises = $this->rolesCreables($request->user());

        if (empty($autorises)) {
            abort(403);
        }

        $roles = Role::whereIn('name', $autorises)->orderBy('name')->get();

        // Pré-sélection via ?role=dpa | superviseur | agent
        $role = $request->filled('role')
            ? $roles->first(fn ($r) => strtolower($r->name) === strtolower($request->role))
            : null;

        return view('users.create', compact('roles', 'role'));
    }

    /**
     * CRÉER UN UTILISATEUR
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $autorises = $this->rolesCreables($request->user());

        if (empty($autorises)) {
            abort(403);
        }

        $roleName = $request->role;

        if (!in_array($roleName, $autorises, true)) {
            return back()
                ->withInput()
                ->with('error', 'Le rôle sélectionné n’est pas autorisé.');
        }

        // La préfecture n'est PAS enregistrée dans users :
        // le rattachement se fait dans rattachements_prefecture.
        DB::transaction(function () use ($request, $roleName) {
            $user = User::create([
                'name'      => $request->name,
                'email'     => $request->email,
                'telephone' => $request->telephone,
                'password'  => Hash::make($request->password),
                'statut'    => true,
            ]);

            $user->syncRoles([$roleName]);
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'Utilisateur créé avec succès.');
    }

    /**
     * AFFICHER UN UTILISATEUR
     */
    public function show(User $user): View
    {
        $user->load([
            'roles',
            'rattachementsPrefecture.prefecture',
            'rattachementPrefectureActif.prefecture',
        ]);

        $prefectures = Prefecture::orderBy('nom')->get();

        return view('users.show', compact('user', 'prefectures'));
    }

    /**
     * FORMULAIRE DE MODIFICATION
     */
    public function edit(User $user): View
    {
        $user->load('roles');

        $roles = Role::orderBy('name')->get();

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * MODIFIER UN UTILISATEUR
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        // Le rôle n'est pas une colonne de users : on le traite à part
        $roleName = $data['role'] ?? null;
        unset($data['role'], $data['role_id']);

        // Un administrateur ne peut pas se retirer son propre rôle
        if ($roleName && Auth::id() === $user->id && $roleName !== 'Administrateur') {
            return back()
                ->withInput()
                ->with('error', 'Vous ne pouvez pas modifier votre propre rôle.');
        }

        DB::transaction(function () use ($user, $data, $roleName) {
            $user->update($data);

            if ($roleName) {
                $user->syncRoles([$roleName]);
            }
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'Utilisateur modifié avec succès.');
    }

    /**
     * LISTE DES AGENTS (route agents-recenseurs)
     */
    public function agents(Request $request): View
    {
        $search = $request->input('search');

        $users = User::role('Agent')
            ->with(['roles', 'rattachementPrefectureActif.prefecture'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('telephone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $roles = Role::orderBy('name')->get();

        return view('users.index', compact('users', 'roles', 'search'));
    }

    /**
     * RATTACHER / MUTER UN UTILISATEUR (historique conservé)
     */
    public function rattacherPrefecture(Request $request, User $user): RedirectResponse
    {
        $authenticatedUser = $request->user();

        if (!$authenticatedUser instanceof User || !$authenticatedUser->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'prefecture_id' => ['required', 'exists:prefectures,idPrefecture'],
        ]);

        DB::transaction(function () use ($user, $validated) {

            $dateDebutNouveau = now()->startOfDay();

            $rattachementActuel = $user->rattachementPrefectureActif;

            if (
                $rattachementActuel
                && (int) $rattachementActuel->prefecture_id === (int) $validated['prefecture_id']
            ) {
                return;
            }

            if ($rattachementActuel) {
                $rattachementActuel->update([
                    'dateFin' => $dateDebutNouveau->copy()->subDay(),
                    'statut'  => 'termine',
                ]);
            }

            $user->rattachementsPrefecture()->create([
                'prefecture_id' => $validated['prefecture_id'],
                'dateDebut'     => $dateDebutNouveau,
                'dateFin'       => null,
                'statut'        => 'actif',
            ]);
        });

        return back()->with(
            'success',
            'Le rattachement à la nouvelle préfecture a été effectué avec succès.'
        );
    }

    /**
     * SUPPRIMER UN UTILISATEUR
     */
    public function destroy(User $user): RedirectResponse
    {
        if (Auth::id() === $user->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', 'Utilisateur supprimé avec succès.');
    }

    /**
     * ACTIVER / DÉSACTIVER UN COMPTE
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        if (Auth::id() === $user->id) {
            return back()->with('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        $user->statut = !$user->statut;
        $user->save();

        return back()->with('success', 'Le statut du compte a été modifié avec succès.');
    }
}