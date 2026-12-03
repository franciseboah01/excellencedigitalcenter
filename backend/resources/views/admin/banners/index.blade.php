@extends('admin.layout')

@section('title', 'Bannières & Promos · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Bannières d’accueil &amp; Offres promotionnelles</h1>
            <p class="muted">Créez des bannières défilantes cliquables vers vos formations ou services, avec réduction temporaire appliquée automatiquement.</p>
        </div>
        <a class="button" href="{{ route('admin.banners.create') }}">Nouvelle bannière</a>
    </div>

    @if ($banners->isEmpty())
        <div class="card">Aucune bannière enregistrée. La bannière EDC par défaut s’affiche dans l’application mobile.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Aperçu</th>
                        <th>Titre</th>
                        <th>Cible</th>
                        <th>Promotion</th>
                        <th>Période</th>
                        <th>Ordre</th>
                        <th>État</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($banners as $banner)
                        <tr>
                            <td>
                                @if ($banner->imageUrl())
                                    <img src="{{ $banner->imageUrl() }}" alt="Aperçu" style="width: 72px; height: 42px; object-fit: cover; border-radius: 8px; border: 1px solid #34344d; display: block;">
                                @else
                                    <span class="muted">Fond bleu EDC</span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $banner->title }}</strong>
                                @if ($banner->subtitle)
                                    <div class="muted" style="font-size: .84rem; margin-top: 2px;">{{ \Illuminate\Support\Str::limit($banner->subtitle, 65) }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge">{{ \App\Models\HomeBanner::TARGET_LABELS[$banner->target_type] ?? $banner->target_type }}</span><br>
                                @if ($banner->target_type === 'formation' && $banner->formation)
                                    <strong>{{ $banner->formation->title }}</strong>
                                @elseif ($banner->target_type === 'service' && $banner->service)
                                    <strong>{{ $banner->service->title }}</strong>
                                @elseif ($banner->action_url)
                                    <span class="muted" style="font-size: .82rem;">{{ \Illuminate\Support\Str::limit($banner->action_url, 40) }}</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($banner->discount_percent)
                                    <span class="badge active">-{{ $banner->discount_percent }} %</span>
                                @else
                                    <span class="muted">Aucune</span>
                                @endif
                            </td>
                            <td style="font-size: .84rem;">
                                @if ($banner->starts_at || $banner->ends_at)
                                    <div>Du : {{ $banner->starts_at?->format('d/m/Y H:i') ?? 'Immédiat' }}</div>
                                    <div>Au : {{ $banner->ends_at?->format('d/m/Y H:i') ?? 'Illimité' }}</div>
                                @else
                                    <span class="muted">Permanente</span>
                                @endif
                            </td>
                            <td>{{ $banner->sort_order }}</td>
                            <td>
                                @if ($banner->isCurrentlyRunning())
                                    <span class="badge active">En ligne</span>
                                @elseif ($banner->is_active)
                                    <span class="badge">Programmée / Expirée</span>
                                @else
                                    <span class="badge inactive">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="{{ route('admin.banners.edit', $banner) }}">Modifier</a>
                                    <form
                                        method="post"
                                        action="{{ route('admin.banners.destroy', $banner) }}"
                                        class="inline"
                                        data-confirm="Supprimer définitivement cette bannière ?"
                                        data-confirm-title="Supprimer la bannière ?"
                                        data-confirm-button="Supprimer"
                                        data-confirm-variant="danger"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="danger">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $banners->links() }}</div>
    @endif
@endsection
