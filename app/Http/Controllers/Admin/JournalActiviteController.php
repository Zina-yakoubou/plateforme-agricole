<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class JournalActiviteController extends Controller
{
    public function index(Request $request)
    {
        $table = Schema::hasTable('activity_log')
            ? 'activity_log'
            : (Schema::hasTable('journal_activites') ? 'journal_activites' : null);

        if (! $table) {
            return view('admin.journal.index', [
                'activites' => collect(),
                'users' => User::orderBy('name')->get(),
                'tableManquante' => true,
            ]);
        }

        $query = DB::table($table . ' as a')
            ->leftJoin('users as u', 'u.id', '=', 'a.causer_id')
            ->select([
                'a.*',
                'u.name as user_name',
                'u.email as user_email',
            ]);

        // Filtre par utilisateur
        if ($request->filled('user_id')) {
            $query->where('a.causer_id', $request->input('user_id'));
        }

        // Filtre par type d'action / événement
        if ($request->filled('event')) {
            $query->where('a.event', $request->input('event'));
        }

        // Recherche dans la description ou le type d'objet
        if ($request->filled('search')) {
            $terme = $request->input('search');
            $query->where(function ($q) use ($terme) {
                $q->where('a.description', 'like', "%{$terme}%")
                  ->orWhere('a.subject_type', 'like', "%{$terme}%")
                  ->orWhere('a.log_name', 'like', "%{$terme}%");
            });
        }

        // Filtre par date de début
        if ($request->filled('date_debut')) {
            $query->whereDate('a.created_at', '>=', $request->input('date_debut'));
        }

        // Filtre par date de fin
        if ($request->filled('date_fin')) {
            $query->whereDate('a.created_at', '<=', $request->input('date_fin'));
        }

        $activites = $query
            ->orderByDesc('a.created_at')
            ->orderByDesc('a.id')
            ->paginate(20)
            ->withQueryString();

        $events = DB::table($table)
            ->whereNotNull('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event');

        $users = User::orderBy('name')->get();

        return view('admin.journal.index', [
            'activites' => $activites,
            'users' => $users,
            'events' => $events,
            'tableManquante' => false,
        ]);
    }
}