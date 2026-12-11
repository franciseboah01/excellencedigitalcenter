@extends('site.layout')

@php
    $imageUrl = $formation->imageUrl();
    $objectives = $formation->objectivesList();
    $prerequisites = is_string($formation->prerequisites) && trim($formation->prerequisites) !== ''
        ? trim($formation->prerequisites)
        : null;
    $minPayment = ($formation->min_payment_amount && $formation->min_payment_amount > 0 && $formation->min_payment_amount < $effectivePrice)
        ? (int) $formation->min_payment_amount
        : null;
    $whatsappDigits = preg_replace('/\D+/', '', (string) ($contact['whatsapp'] ?? ''));
    $whatsappMessage = rawurlencode("Bonjour EDC, j’aimerais en savoir plus sur la formation « {$formation->title} ».");
    $whatsappUrl = $whatsappDigits !== '' ? "https://wa.me/{$whatsappDigits}?text={$whatsappMessage}" : null;
    $metaDescription = \Illuminate\Support\Str::limit(strip_tags($formation->description), 160);
@endphp

@section('title', $formation->title.' · Formation EDC')
@section('meta_description', $metaDescription)
@section('meta_head')
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $formation->title }} · Excellence Digital Center">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($imageUrl)
        <meta property="og:image" content="{{ $imageUrl }}">
    @endif
    <meta name="twitter:card" content="{{ $imageUrl ? 'summary_large_image' : 'summary' }}">
@endsection

@section('content')
    <section class="section">
        <div class="container">
            <div class="breadcrumb">
                <a href="{{ route('site.home') }}">Accueil</a>
                <span>/</span>
                <a href="{{ route('site.formations') }}">Formations</a>
                <span>/</span>
                <span>{{ $formation->title }}</span>
            </div>

            <div class="detail-layout">
                <div>
                    <div class="detail-hero-media">
                        @if ($imageUrl)
                            <img src="{{ $imageUrl }}" alt="{{ $formation->title }}">
                        @else
                            <div class="card-media-placeholder" style="font-size:1.15rem;">EDC · {{ $formation->module?->name ?? 'Formation' }}</div>
                        @endif
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px;">
                        <span class="tag">{{ $formation->module?->name ?? 'Formation' }}</span>
                        @if ($discountPercent)
                            <span class="promo-badge">-{{ $discountPercent }}% PROMO</span>
                        @endif
                    </div>

                    <h1 style="margin:0 0 8px;color:var(--deep);font-size:clamp(1.5rem,3.6vw,2.15rem);line-height:1.2;">
                        {{ $formation->title }}
                    </h1>

                    <div class="kpi-pills">
                        <span class="kpi-pill">⏱️ {{ $formation->duration }}</span>
                        @if ($formation->courses_count > 0)
                            <span class="kpi-pill">📚 {{ $formation->courses_count }} chapitre{{ $formation->courses_count > 1 ? 's' : '' }}</span>
                        @endif
                        @if ($formation->quizzes_count > 0)
                            <span class="kpi-pill">📝 {{ $formation->quizzes_count }} quiz</span>
                        @endif
                        <span class="kpi-pill">🎓 Certificat vérifiable QR Code</span>
                        @if ($formation->learners_count >= 5)
                            <span class="kpi-pill">👥 Déjà {{ $formation->learners_count }} apprenants</span>
                        @endif
                    </div>

                    <div class="card" style="margin-top:20px;">
                        <h2 style="margin:0 0 10px;color:var(--deep);font-size:1.18rem;">Présentation</h2>
                        <p style="margin:0;white-space:pre-line;">{{ $formation->description }}</p>
                    </div>

                    @if ($objectives !== [])
                        <div class="card" style="margin-top:16px;">
                            <h2 style="margin:0 0 6px;color:var(--deep);font-size:1.18rem;">Ce que vous allez apprendre</h2>
                            <ul class="check-list">
                                @foreach ($objectives as $objective)
                                    <li>
                                        <span style="color:#059669;font-weight:900;">✓</span>
                                        <span>{{ $objective }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($prerequisites !== null)
                        <div class="card" style="margin-top:16px;">
                            <h2 style="margin:0 0 8px;color:var(--deep);font-size:1.18rem;">Prérequis &amp; Public cible</h2>
                            <p style="margin:0;white-space:pre-line;" class="muted">{{ $prerequisites }}</p>
                        </div>
                    @endif

                    @if ($formation->resources->isNotEmpty())
                        <div class="card" style="margin-top:16px;">
                            <h2 style="margin:0 0 4px;color:var(--deep);font-size:1.18rem;">Programme de la formation</h2>
                            <p class="muted" style="margin:0;font-size:.9rem;">
                                {{ $formation->courses_count }} chapitre{{ $formation->courses_count > 1 ? 's' : '' }} débloqués automatiquement dès votre 1er paiement validé.
                            </p>
                            <ul class="curriculum-list">
                                @foreach ($formation->resources->take(20) as $index => $resource)
                                    @php
                                        $sectionLabel = \App\Models\CourseResource::SECTION_LABELS[$resource->section] ?? 'Cours';
                                        $icon = $resource->hasVideo() ? '🎬' : (is_string($resource->file_path) && trim($resource->file_path) !== '' ? '📎' : '📄');
                                    @endphp
                                    <li class="curriculum-item">
                                        <div style="min-width:0;">
                                            <div style="font-weight:700;color:var(--deep);font-size:.94rem;">
                                                {{ $icon }} {{ $index + 1 }}. {{ $resource->title }}
                                            </div>
                                            <div class="muted" style="font-size:.82rem;">
                                                {{ $sectionLabel }}@if ($resource->duration) · {{ $resource->duration }}@endif
                                            </div>
                                        </div>
                                        <span title="Débloqué après inscription et paiement" style="font-size:.95rem;flex-shrink:0;">🔒</span>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($formation->quizzes_count > 0)
                                <div style="margin-top:10px;font-size:.88rem;color:var(--deep);font-weight:700;">
                                    + {{ $formation->quizzes_count }} quiz d’évaluation corrigé{{ $formation->quizzes_count > 1 ? 's' : '' }} &amp; certificat officiel EDC
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="card" style="margin-top:16px;">
                        <h2 style="margin:0 0 6px;color:var(--deep);font-size:1.18rem;">Ce qui est inclus</h2>
                        <ul class="check-list">
                            <li><span style="color:var(--blue);font-weight:900;">✓</span><span>Accès immédiat aux cours dès votre 1er paiement validé</span></li>
                            <li><span style="color:var(--blue);font-weight:900;">✓</span><span>Suivi de progression, quiz corrigés et visioconférences</span></li>
                            <li><span style="color:var(--blue);font-weight:900;">✓</span><span>Certificat officiel avec QR Code vérifiable par les recruteurs</span></li>
                            <li><span style="color:var(--blue);font-weight:900;">✓</span><span>Accompagnement direct via le Chat intégré de l’application EDC</span></li>
                        </ul>
                    </div>
                </div>

                <aside class="detail-sticky">
                    <div class="card">
                        <div class="muted" style="font-size:.85rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;">
                            Tarif de la formation
                        </div>
                        <div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;margin-top:6px;">
                            <span style="font-size:1.85rem;font-weight:900;color:var(--deep);">
                                {{ number_format($effectivePrice, 0, ',', ' ') }} FCFA
                            </span>
                            @if ($discountPercent)
                                <span class="muted" style="text-decoration:line-through;font-size:1rem;">
                                    {{ number_format($basePrice, 0, ',', ' ') }} FCFA
                                </span>
                            @endif
                        </div>

                        @if ($minPayment !== null)
                            <div class="installment-box">
                                ✓ Payable en tranches dès {{ number_format($minPayment, 0, ',', ' ') }} FCFA · Accès immédiat dès le 1er versement
                            </div>
                        @endif

                        <div style="display:grid;gap:10px;margin-top:18px;">
                            <a class="btn" href="{{ route('site.download') }}" style="width:100%;padding:13px 18px;">
                                S’inscrire dans l’app EDC
                            </a>
                            @if ($whatsappUrl)
                                <a class="btn outline" href="{{ $whatsappUrl }}" target="_blank" rel="noopener" style="width:100%;">
                                    Poser une question sur WhatsApp
                                </a>
                            @endif
                        </div>

                        <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);font-size:.85rem;" class="muted">
                            <div style="font-weight:700;color:var(--deep);margin-bottom:4px;">🔒 Paiement 100 % sécurisé</div>
                            <div>Mobile Money (Wave, Orange, MTN, Moov) ou Carte bancaire directement dans l’application EDC.</div>
                        </div>
                    </div>
                </aside>
            </div>

            @if ($relatedFormations->isNotEmpty())
                <div style="margin-top:44px;">
                    <div class="section-head">
                        <h2>Autres formations EDC</h2>
                        <a class="btn outline" href="{{ route('site.formations') }}">Tout le catalogue →</a>
                    </div>
                    <div class="grid">
                        @foreach ($relatedFormations as $other)
                            @php($otherImg = $other->imageUrl())
                            <article class="card media-card">
                                <a href="{{ route('site.formations.show', $other->slug) }}" style="color:inherit;text-decoration:none;display:flex;flex-direction:column;height:100%;">
                                    <div class="card-media">
                                        @if ($otherImg)
                                            <img src="{{ $otherImg }}" alt="{{ $other->title }}" loading="lazy">
                                        @else
                                            <div class="card-media-placeholder">EDC · Formation</div>
                                        @endif
                                    </div>
                                    <div class="card-body">
                                        <div><span class="tag">{{ $other->module?->name ?? 'Formation' }}</span></div>
                                        <h3>{{ $other->title }}</h3>
                                        <div class="price">{{ number_format($other->price, 0, ',', ' ') }} FCFA · {{ $other->duration }}</div>
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
