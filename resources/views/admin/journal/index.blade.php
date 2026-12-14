@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Journal d'activités</h1>
            <p class="text-sm text-gray-500">Suivi chronologique des actions et opérations enregistrées dans SIRA</p>
        </div>
    </div>

    @if(!empty($tableManquante))
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800">
            Aucune table de journalisation (<code>activity_log</code> ou <code>journal_activites</code>) n'a encore été détectée dans la base de données.
        </div>
    @else
        {{-- Barre de filtres --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <form method="GET" action="{{ route('admin.journal.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div>
                    <label for="search" class="block text-xs font-medium text-gray-500 mb-1">Recherche</label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                           placeholder="Description, module..."
                           class="w-full rounded-lg border-gray-300 text-xs">
                </div>

                <div>
                    <label for="user_id" class="block text-xs font-medium text-gray-500 mb-1">Utilisateur</label>
                    <select name="user_id" id="user_id" class="w-full rounded-lg border-gray-300 text-xs">
                        <option value="">Tous les utilisateurs</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>
                                {{ $u->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="event" class="block text-xs font-medium text-gray-500 mb-1">Action</label>
                    <select name="event" id="event" class="w-full rounded-lg border-gray-300 text-xs">
                        <option value="">Toutes les actions</option>
                        @foreach($events ?? [] as $ev)
                            <option value="{{ $ev }}" @selected(request('event') === $ev)>
                                {{ ucfirst($ev) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="date_debut" class="block text-xs font-medium text-gray-500 mb-1">Du</label>
                    <input type="date" name="date_debut" id="date_debut" value="{{ request('date_debut') }}"
                           class="w-full rounded-lg border-gray-300 text-xs">
                </div>

                <div>
                    <label for="date_fin" class="block text-xs font-medium text-gray-500 mb-1">Au</label>
                    <input type="date" name="date_fin" id="date_fin" value="{{ request('date_fin') }}"
                           class="w-full rounded-lg border-gray-300 text-xs">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full inline-flex justify-center items-center rounded-lg bg-[#006a4f] px-3 py-2 text-xs font-semibold text-white hover:bg-[#156c52]">
                        Filtrer
                    </button>
                    <a href="{{ route('admin.journal.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
                        Effacer
                    </a>
                </div>
            </form>
        </div>

        {{-- Tableau --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                <thead class="bg-gray-50 text-gray-600 font-semibold uppercase">
                    <tr>
                        <th class="px-4 py-3">Date / Heure</th>
                        <th class="px-4 py-3">Utilisateur</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Description</th>
                        <th class="px-4 py-3">Élément concerné</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse($activites as $act)
                        <tr class="hover:bg-emerald-50/40">
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600">
                                {{ \Carbon\Carbon::parse($act->created_at)->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-900">
                                <div>{{ $act->user_name ?? 'Système' }}</div>
                                @if(!empty($act->user_email))
                                    <div class="text-[11px] text-gray-400">{{ $act->user_email }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-[#006a4f]">
                                    {{ $act->event ?? ($act->log_name ?? 'activité') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-800">
                                {{ $act->description ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-gray-500">
                                @if(!empty($act->subject_type))
                                    <span>{{ class_basename($act->subject_type) }}</span>
                                    @if(!empty($act->subject_id))
                                        <span class="text-gray-400">#{{ $act->subject_id }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                Aucune activité trouvée pour ces critères.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if(method_exists($activites, 'hasPages') && $activites->hasPages())
                <div class="border-t border-gray-200 px-4 py-3">
                    {{ $activites->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
@endsection