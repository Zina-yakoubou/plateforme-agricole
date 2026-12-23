<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class JournalActiviteController extends Controller
{
    public function index(Request $request)
    {
        $hasJournalTable = Schema::hasTable('journal_activites');
        $hasActivityLog  = Schema::hasTable('activity_log');
        $tableExiste     = $hasJournalTable || $hasActivityLog;

        if (! $tableExiste) {
            return view('admin.journal.index', [
                'tableExiste' => false,
                'activites'   => collect(),
                'actions'     => collect(),
                'source'      => null,
            ]);
        }

        if ($hasJournalTable) {
            $query = DB::table('journal_activites')->orderByDesc('created_at');

            if ($request->filled('action')) {
                $query->where('action', $request->string('action'));
            }

            if ($request->filled('q')) {
                $terme = '%' . $request->string('q') . '%';
                $query->where(function ($q) use ($terme) {
                    $q->where('description', 'like', $terme)
                      ->orWhere('action', 'like', $terme);
                });
            }

            $activites = $query->paginate(25)->withQueryString();
            $actions   = DB::table('journal_activites')
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action');

            return view('admin.journal.index', [
                'tableExiste' => true,
                'activites'   => $activites,
                'actions'     => $actions,
                'source'      => 'journal_activites',
            ]);
        }

        // Repli si seule la table Spatie activity_log existe
        $query = DB::table('activity_log')->orderByDesc('id');

        if ($request->filled('q')) {
            $terme = '%' . $request->string('q') . '%';
            $query->where('description', 'like', $terme);
        }

        $activites = $query->paginate(25)->withQueryString();

        return view('admin.journal.index', [
            'tableExiste' => true,
            'activites'   => $activites,
            'actions'     => collect(),
            'source'      => 'activity_log',
        ]);
    }
}
