@extends('site.layout')

@section('title', 'Excellence Digital Center · Formations & Services Numériques')

@section('content')
    <section class="hero">
        <div class="container">
            <span class="pill">Former • Créer • Réussir</span>
            <h1>Développez vos compétences digitales et concrétisez vos projets avec EDC</h1>
            <p>
                Formations certifiantes accessibles sur mobile, séances en visioconférence, accompagnement sur mesure et services numériques professionnels.
            </p>
            <div class="hero-actions">
                <a class="btn yellow" href="{{ route('site.download') }}">Télécharger l’application mobile</a>
                <a class="btn outline" href="{{ route('site.formations') }}">Découvrir les formations</a>
                <a class="btn outline" href="{{ route('site.services') }}">Voir nos services</a>
            </div>

            <div class="stats-grid">
                <div class="card" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;">
                    <div style="font-size:clamp(1.4rem,4vw,1.9rem);font-weight:900;">{{ $stats['formations'] }}</div>
                    <div style="color:#dbeafe;font-size:.9rem;">Formations actives</div>
                </div>
                <div class="card" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;">
                    <div style="font-size:clamp(1.4rem,4vw,1.9rem);font-weight:900;">{{ $stats['services'] }}</div>
                    <div style="color:#dbeafe;font-size:.9rem;">Services numériques</div>
                </div>
                <div class="card" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;">
                    <div style="font-size:clamp(1.4rem,4vw,1.9rem);font-weight:900;">{{ $stats['clients'] }}</div>
                    <div style="color:#dbeafe;font-size:.9rem;">Membres inscrits</div>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <h2>Nos formations phares</h2>
                    <p class="muted" style="margin:4px 0 0;">Cours, exercices, quiz, visioconférences et certificat officiel.</p>
                </div>
                <a class="btn outline" href="{{ route('site.formations') }}">Toutes les formations →</a>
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
                            <p class="muted" style="margin:0;">{{ \Illuminate\Support\Str::limit($formation->description, 120) }}</p>
                            <div class="price">{{ number_format($formation->price, 0, ',', ' ') }} FCFA · {{ $formation->duration }}</div>
                            <div style="margin-top:12px;">
                                <a href="{{ route('site.formations.show', $formation->slug) }}" style="font-weight:700;">Voir le détail →</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="card muted">Nos formations seront bientôt publiées.</div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="section" style="background:#fff;border-top:1px solid var(--border);border-bottom:1px solid var(--border);">
        <div class="container">
            <div class="section-head">
                <div>
                    <h2>Nos services numériques</h2>
                    <p class="muted" style="margin:4px 0 0;">Des solutions professionnelles pour entreprises, indépendants et particuliers.</p>
                </div>
                <a class="btn outline" href="{{ route('site.services') }}">Tous les services →</a>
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
                            <p class="muted" style="margin:0;">{{ \Illuminate\Support\Str::limit($service->description, 120) }}</p>
                            <div class="price">
                                {{ $service->price ? number_format($service->price, 0, ',', ' ').' FCFA' : 'Sur devis' }}
                            </div>
                            <div style="margin-top:12px;">
                                <a href="{{ route('site.services.show', $service->slug) }}" style="font-weight:700;">Voir le détail →</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="card muted">Nos services seront bientôt publiés.</div>
                @endforelse
            </div>
        </div>
    </section>

    @if ($posts->isNotEmpty())
        <section class="section">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2>Derniers articles du Blog</h2>
                        <p class="muted" style="margin:4px 0 0;">Conseils, tutoriels et actualités du numérique.</p>
                    </div>
                    <a class="btn outline" href="{{ route('site.blog.index') }}">Voir le blog →</a>
                </div>
                <div class="grid">
                    @foreach ($posts as $post)
                        <article class="card">
                            <span class="muted" style="font-size:.82rem;">{{ $post->published_at?->format('d/m/Y') }}</span>
                            <h3><a href="{{ route('site.blog.show', $post->slug) }}">{{ $post->title }}</a></h3>
                            <p class="muted" style="margin:0 0 12px;">{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body), 120) }}</p>
                            <a href="{{ route('site.blog.show', $post->slug) }}" style="font-weight:700;">Lire l’article →</a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($faqs->isNotEmpty())
        <section class="section" style="padding-top: 12px;">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2>Questions fréquentes</h2>
                    </div>
                    <a class="btn outline" href="{{ route('site.faq') }}">Toute la FAQ →</a>
                </div>
                @foreach ($faqs as $faq)
                    <details class="faq-item">
                        <summary>{{ $faq->question }}</summary>
                        <p>{{ $faq->answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif
@endsection
