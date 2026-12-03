@extends('admin.layout')

@section('title', 'Journal d’audit · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Journal d’activité (Audit)</h1>
            <p class="muted">Historique des actions sensibles réalisées par les administrateurs (accès réservé au Super Admin).</p>
        </div>
    </div>

    <form method="get" class="card" style="margin-bottom: 18px;">
        <div class="grid" style="align-items: end;">
            <div>
                <label for="audit-search">Rechercher</label>
                <input id="audit-search" name="search" value="{{ $search }}" placeholder="Action, description ou acteur...">
            </div>
            <div>
                <label for="audit-category">Catégorie</label>
                <select id="audit-category" name="category">
                    <option value="">---------------</option>
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}" @selected($selectedCategory === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="audit-actor">Administrateur</label>
                <select id="audit-actor" name="user_id">
                    <option value="">---------------</option>
                    @foreach ($admins as $admin)
                        <option value="{{ $admin->id }}" @selected($selectedActorId === $admin->id)>
                            {{ $admin->name }} ({{ $admin->roleLabel() }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="actions">
                <button type="submit">Filtrer</button>
                @if ($search !== '' || $selectedCategory !== '' || $selectedActorId !== null)
                    <a class="button secondary" href="{{ route('admin.audit.index') }}">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    @if ($logs->isEmpty())
        <div class="card">Aucune entrée dans le journal d’audit pour le moment.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Acteur</th>
                        <th>Catégorie</th>
                        <th>Description</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td style="white-space: nowrap;">{{ $log->created_at?->format('d/m/Y H:i:s') ?? '—' }}</td>
                            <td>
                                <strong>{{ $log->actor_name }}</strong><br>
                                <span class="badge" style="font-size: .75rem;">
                                    {{ $log->actor_role === 'super_admin' ? 'Super Admin' : ($log->actor_role === 'admin' ? 'Admin' : $log->actor_role) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge">{{ $categories[$log->category] ?? ucfirst($log->category) }}</span><br>
                                <span class="muted" style="font-size: .75rem;"><code>{{ $log->action }}</code></span>
                            </td>
                            <td>{{ $log->description }}</td>
                            <td class="muted" style="font-size: .85rem;">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $logs->links() }}</div>
    @endif
@endsection
