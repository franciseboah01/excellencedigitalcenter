@extends('site.layout')

@section('title', 'Nos services · Excellence Digital Center')

@section('content')
    <section class="section">
        <div class="container">
            <h1 style="margin-top:0;color:var(--deep);">Nos services numériques</h1>
            <p class="muted" style="margin-bottom:20px;">Commandez directement depuis l’application mobile EDC et suivez l’avancement en temps réel.</p>

            <div class="chips">
                <a class="chip {{ $selectedCategoryId === null ? 'active' : '' }}" href="{{ route('site.services') }}">Toutes les catégories</a>
                @foreach ($categories as $category)
                    <a
                        class="chip {{ $selectedCategoryId === $category->id ? 'active' : '' }}"
                        href="{{ route('site.services', ['category_id' => $category->id]) }}"
                    >
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>

            <div class="grid">
                @forelse ($services as $service)
                    @php($imageUrl = $service->imageUrl())
                    <article class="card media-card">
                        <div class="card-media">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="{{ $service->title }}" loading="lazy">
                            @else
                                <div class="card-media-placeholder">EDC · Service</div>
                            @endif
                        </div>
                        <div class="card-body">
                            <div><span class="tag">{{ $service->category?->name ?? 'Service' }}</span></div>
                            <h3><a href="{{ route('site.services.show', $service->slug) }}" style="color:var(--deep);">{{ $service->title }}</a></h3>
                            <p class="muted" style="margin:0;">{{ \Illuminate\Support\Str::limit($service->description, 150) }}</p>
                            <div class="price">
                                {{ $service->price ? number_format($service->price, 0, ',', ' ').' FCFA' : 'Sur devis' }}
                            </div>
                            <div style="margin-top:14px;">
                                <a class="btn" href="{{ route('site.services.show', $service->slug) }}">Voir le détail</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="card muted">Aucun service disponible dans cette catégorie pour le moment.</div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
