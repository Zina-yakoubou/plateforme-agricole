@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- En-tête --}}
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Journal d'activités</h1>
        <p class="mt-1 text-sm text-slate-500">
            Suivi chronologique des actions et opérations enregistrées dans {{ $appNom ?? config('app.name', 'SIRA') }}.
        </p>
    </div>

    @if (! $tableExiste)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            Aucune table de journalisation (<code>activity_log</code> ou <code>journal_activites</code>) n'a encore été détectée dans la base de données.
        </div>
    @else
        {{-- Filtres --}}
        <form method="GET" action="{{ route('admin.journal.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
            <div class="min-w-[220px] flex-1">
                <label for="q" class="mb-1 block text-xs font-medium text-slate-600">Recherche</label>
                <input
                    type="text"
                    id="q"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Description ou code d'action..."
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                >
            </div>

            <div class="w-full sm:w-56">
                <label for="action" class="mb-1 block text-xs font-medium text-slate-600">Type d'action</label>
                <select
                    id="action"
                    name="action"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                >
                    <option value="">Toutes les actions</option>
                    @foreach ($actions as $act)
                        <option value="{{ $act }}" @selected(request('action') === $act)>
                            {{ $act }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <button
                    type="submit"
                    class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800"
                >
                    Filtrer
                </button>
                @if (request()->hasAny(['q', 'action']))
                    <a
                        href="{{ route('admin.journal.index') }}"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Réinitialiser
                    </a>
                @endif
            </div>
        </form>

        {{-- Tableau des activités --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Date &amp; heure</th>
                            <th class="px-4 py-3">Utilisateur</th>
                            <th class="px-4 py-3">Action</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($activites as $activite)
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                    {{ $activite->created_at?->format('d/m/Y H:i') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900">
                                    {{ $activite->user?->name ?? 'Système' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                                        {{ $activite->action }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    {{ $activite->description }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-500">
                                    {{ $activite->ip ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Aucune activité enregistrée pour le moment.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($activites->hasPages())
                <div class="border-t border-slate-200 px-4 py-3">
                    {{ $activites->links() }}
                </div>
            @endif
        </div>
    @endif

</div>
@endsection
