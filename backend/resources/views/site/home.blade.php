@extends('site.layout')

@php($waDigits = ! empty($contact['whatsapp']) ? preg_replace('/\D+/', '', $contact['whatsapp']) : null)

@section('title', 'Excellence Digital Center (EDC) · Formations Certifiantes & Solutions Digitales')

@section('content')
    <section class="hero">
        <div class="container">
            <span class="pill">Former • Créer • Réussir — Sirasso / Korhogo &amp; partout sur mobile</span>
            <h1>Ne laisse plus le numérique te fermer des portes.</h1>
            <p>
                Forme-toi directement depuis ton smartphone, paie en tranches à ton rythme et décroche un certificat officiel vérifiable par QR Code — ou confie-nous la création de ton site web et de ton application mobile.
            </p>
            <div class="hero-actions">
                <a class="btn yellow" href="{{ route('site.download') }}">Télécharger l’application EDC</a>
                <a class="btn ghost-light" href="{{ route('site.formations') }}">Découvrir les formations</a>
                @if (! empty($waDigits))
                    <a
                        class="btn whatsapp"
                        href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode('Bonjour EDC, je viens du site web et je souhaite être guidé(e) pour choisir une formation ou un service.') }}"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        💬 Parler sur WhatsApp
                    </a>
                @endif
            </div>

            <div class="trust-grid">
                <div class="trust-card">
                    <strong>Paiement en tranches</strong>
                    <p>Mobile Money &amp; Carte bancaire intégrés. Tes cours s’ouvrent dès ton 1er versement.</p>
                </div>
                <div class="trust-card">
                    <strong>Certificat QR Code</strong>
                    <p>Officiel et vérifiable en ligne en 2 secondes par tout recruteur ou employeur.</p>
                </div>
                <div class="trust-card">
                    <strong>Vrai suivi humain</strong>
                    <p>Visioconférences + messagerie directe avec ton formateur. Tu n’es jamais seul.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section" style="background:#fff;border-bottom:1px solid var(--border);">
        <div class="container">
            <div class="section-head">
                <div>
                    <h2>Apprendre sans peur, avancer avec fierté</h2>
                    <p class="muted" style="margin:4px 0 0;">Pensé pour les jeunes diplômés, étudiants, employés de bureau, enseignants et entrepreneurs.</p>
                </div>
            </div>
            <div class="grid">
                <article class="card">
                    <div><span class="tag">Pour l’emploi &amp; les études</span></div>
                    <h3>Fini de rater des opportunités</h3>
                    <p class="muted" style="margin:0;">
                        Plus besoin de quitter ta ville ou d’attendre d’avoir toute la somme. Bureautique, Excel, numérique : construis des compétences solides directement depuis ton téléphone.
                    </p>
                </article>
                <article class="card">
                    <div><span class="tag">Pour les professionnels</span></div>
                    <h3>Deviens la personne qu’on respecte au bureau</h3>
                    <p class="muted" style="margin:0;">
                        Gagne en aisance sur Word, Excel administratif et les outils digitaux, en toute discrétion et à ton propre rythme, avec un vrai formateur pour te guider.
                    </p>
                </article>
                <article class="card">
                    <div><span class="tag">Pour les entreprises &amp; projets</span></div>
                    <h3>Une image digitale à la hauteur de ton sérieux</h3>
                    <p class="muted" style="margin:0;">
                        Sites web modernes, applications mobiles et outils sur mesure conçus par une équipe qui prouve son savoir-faire avec sa propre plateforme.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <h2>Nos formations certifiantes</h2>
                    <p class="muted" style="margin:4px 0 0;">Accès aux cours dès le 1er paiement validé · Visioconférences · Quiz corrigés · Certificat officiel QR Code.</p>
                </div>
                <a class="btn outline" href="{{ route('site.formations') }}">Toutes les formations →</a>
            </div>
            <div class="grid">
                @forelse ($formations as $formation)
                    @php($imageUrl = $formation->imageUrl())
                    <article class="card media-card">
                        <a class="card-media" href="{{ route('site.formations.show', $formation->slug) }}" aria-label="Voir le détail de {{ $formation->title }}">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="{{ $formation->title }}" loading="lazy">
                            @else
                                <div class="card-media-placeholder">EDC · Formation</div>
                            @endif
                        </a>
                        <div class="card-body">
                            <div><span class="tag">{{ $formation->module?->name ?? 'Formation' }}</span></div>
                            <h3><a href="{{ route('site.formations.show', $formation->slug) }}" style="color:var(--deep);">{{ $formation->title }}</a></h3>
                            <p class="muted" style="margin:0;">{{ \Illuminate\Support\Str::limit($formation->description, 120) }}</p>
                            <div class="price">{{ number_format($formation->price, 0, ',', ' ') }} FCFA · {{ $formation->duration }}</div>
                            @if ($formation->min_payment_amount)
                                <div class="muted" style="font-size:.85rem;margin-top:4px;font-weight:600;color:#065f46;">
                                    Paiement en tranches dès {{ number_format($formation->min_payment_amount, 0, ',', ' ') }} FCFA
                                </div>
                            @endif
                            <div style="margin-top:12px;display:flex;gap:14px;flex-wrap:wrap;align-items:center;">
                                <a href="{{ route('site.download') }}" style="font-weight:700;">S’inscrire dans l’app →</a>
                                <a href="{{ route('site.formations.show', $formation->slug) }}" class="muted" style="font-size:.88rem;font-weight:600;">Voir le programme</a>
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
                    <h2>Nos services numériques sur mesure</h2>
                    <p class="muted" style="margin:4px 0 0;">Nous avons conçu notre propre plateforme Web &amp; Application Mobile EDC : confiez-nous la vôtre avec sérénité.</p>
                </div>
                <a class="btn outline" href="{{ route('site.services') }}">Tous les services →</a>
            </div>
            <div class="grid">
                @forelse ($services as $service)
                    @php($imageUrl = $service->imageUrl())
                    <article class="card media-card">
                        <a class="card-media" href="{{ route('site.services.show', $service->slug) }}" aria-label="Voir le détail de {{ $service->title }}">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="{{ $service->title }}" loading="lazy">
                            @else
                                <div class="card-media-placeholder">EDC · Service</div>
                            @endif
                        </a>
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

    <section class="section">
        <div class="container">
            <div class="card" style="border-color:#bfdbfe;background:#fff;padding:28px;">
                <div><span class="tag">Certification vérifiable</span></div>
                <h2 style="margin:10px 0 10px;color:var(--deep);font-size:clamp(1.3rem,3vw,1.7rem);">
                    Un certificat que tu seras fier(e) de poser sur la table
                </h2>
                <p class="muted" style="margin:0 0 18px;max-width:780px;font-size:1rem;">
                    Chez EDC, pas de certificat de complaisance. Après validation de tes cours et de tes quiz, tu reçois un certificat officiel A4 muni d’un numéro unique et d’un QR Code. N’importe quel employeur ou administration peut en vérifier l’authenticité en ligne en 2 secondes.
                </p>
                <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
                    <a class="btn" href="{{ route('site.download') }}">Commencer ma formation sur l’app →</a>
                    <a class="btn outline" href="{{ route('site.certificates.verify') }}">🎓 Vérifier un certificat</a>
                </div>
            </div>
        </div>
    </section>

    @if ($posts->isNotEmpty())
        <section class="section" style="padding-top:10px;">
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
        <section class="section" style="background:#fff;border-top:1px solid var(--border);">
            <div class="container">
                <div class="section-head">
                    <div>
                        <h2>Questions fréquentes</h2>
                        <p class="muted" style="margin:4px 0 0;">Tout savoir sur les inscriptions, paiements et certificats.</p>
                    </div>
                    <a class="btn outline" href="{{ route('site.faq') }}">Toutes les questions →</a>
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

    <section class="section">
        <div class="container">
            <div class="cta-band">
                <h2>Ton avenir digital commence par un premier pas.</h2>
                <p>
                    Télécharge l’application EDC gratuitement ou écris-nous sur WhatsApp : on t’aide à choisir le parcours adapté à ton objectif et à ton budget.
                </p>
                <div class="cta-band-actions">
                    <a class="btn yellow" href="{{ route('site.download') }}">Télécharger l’application</a>
                    @if (! empty($waDigits))
                        <a
                            class="btn whatsapp"
                            href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode('Bonjour EDC, je viens du site web et je souhaite être guidé(e) pour choisir une formation ou un service.') }}"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            💬 Discuter sur WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
