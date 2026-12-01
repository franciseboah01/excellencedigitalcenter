@extends('admin.layout')

@section('title', $title.' · Administration EDC')

@section('content')
    <h1>{{ $title }}</h1>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Client</th>
                    <th>{{ $type === 'service-request' ? 'Service' : 'Formation' }}</th>
                    @if ($type === 'service-request')
                        <th>Description</th>
                    @endif
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Mettre à jour</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>
                            {{ $item->user->name }}<br>
                            <span class="muted">{{ $item->user->email }}</span>
                        </td>
                        <td>{{ $type === 'service-request' ? $item->service->title : $item->formation->title }}</td>
                        @if ($type === 'service-request')
                            <td>{{ $item->description }}</td>
                        @endif
                        <td>{{ $item->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td><span class="badge">{{ $statusOptions[$item->status] ?? $item->status }}</span></td>
                        <td>
                            @php($nextStatuses = $allowedTransitions[$item->status] ?? [])
                            @if ($nextStatuses === [])
                                <span class="muted">Statut final</span>
                            @else
                                <form method="post" action="{{ route($statusRoute, $item) }}" class="actions">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" aria-label="Nouveau statut" required>
                                        <option value="">---------------</option>
                                        @foreach ($nextStatuses as $value)
                                            <option value="{{ $value }}">{{ $statusOptions[$value] ?? $value }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit">Enregistrer</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $type === 'service-request' ? 6 : 5 }}">Aucun élément enregistré.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $items->links() }}</div>
@endsection
