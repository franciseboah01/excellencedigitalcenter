@extends('site.layout')

@section('title', 'Nos formations · Excellence Digital Center')

@section('content')
    <section class="section">
        <div class="container">
            <h1 style="margin-top:0;color:var(--deep);">Nos formations certifiantes</h1>
            <p class="muted" style="margin-bottom:20px;">Cours accessibles dès le 1er paiement validé, séances en visioconférence, quiz d’évaluation et certificat officiel.</p>

            <div class="chips">
                <a class="chip {{ $selectedModuleId === null ? 'active' : '' }}" href="{{ route('site.formations') }}">Tous les modules</a>
                @foreach ($modules as $module)
                    <a
                        class="chip {{ $selectedModuleId === $module->id ? 'active' : '' }}"
                        href="{{ route('site.formations', ['module_id' => $module->id]) }}"
                    >
                        {{ $module->name }}
                    </a>
                @endforeach
            </div>

            <div class="grid">
                @forelse ($formations as $formation)
                    @php($imageUrl = $formation->imageUrl())
                    <article class="card media-card">
                        <div class="card-media">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="{{ $formation->title }}" loading="lazy">
                            @else
                                <div class="card-media-placeholder">EDC · Formation</div>
                            @endif
                        </div>
                        <div class="card-body">
                            <div><span class="tag">{{ $formation->module?->name ?? 'Formation' }}</span></div>
                            <h3><a href="{{ route('site.formations.show', $formation->slug) }}" style="color:var(--deep);">{{ $formation->title }}</a></h3>
                            <p class="muted" style="margin:0;">{{ \Illuminate\Support\Str::limit($formation->description, 150) }}</p>
                            <div class="price">{{ number_format($formation->price, 0, ',', ' ') }} FCFA · {{ $formation->duration }}</div>
                            @if ($formation->min_payment_amount && $formation->min_payment_amount < $formation->price)
                                <div class="muted" style="font-size:.85rem;margin-top:4px;">
                                    Paiement en tranches dès {{ number_format($formation->min_payment_amount, 0, ',', ' ') }} FCFA
                                </div>
                            @endif
                            <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;">
                                <a class="btn" href="{{ route('site.formations.show', $formation->slug) }}">Voir le programme</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="card muted">Aucune formation disponible dans ce module pour le moment.</div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
