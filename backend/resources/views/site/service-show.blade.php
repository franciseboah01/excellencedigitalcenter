@extends('site.layout')

@php
    $imageUrl = $service->imageUrl();
    $whatsappDigits = preg_replace('/\D+/', '', (string) ($contact['whatsapp'] ?? ''));
    $whatsappMessage = rawurlencode("Bonjour EDC, j’aimerais commander ou obtenir des informations sur le service « {$service->title} ».");
    $whatsappUrl = $whatsappDigits !== '' ? "https://wa.me/{$whatsappDigits}?text={$whatsappMessage}" : null;
    $metaDescription = \Illuminate\Support\Str::limit(strip_tags($service->description), 160);
@endphp

@section('title', $service->title.' · Service EDC')
@section('meta_description', $metaDescription)
@section('meta_head')
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $service->title }} · Excellence Digital Center">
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
                <a href="{{ route('site.services') }}">Services</a>
                <span>/</span>
                <span>{{ $service->title }}</span>
            </div>

            <div class="detail-layout">
                <div>
                    <div class="detail-hero-media">
                        @if ($imageUrl)
                            <img src="{{ $imageUrl }}" alt="{{ $service->title }}">
                        @else
                            <div class="card-media-placeholder" style="font-size:1.15rem;">EDC · {{ $service->category?->name ?? 'Service' }}</div>
                        @endif
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px;">
                        <span class="tag">{{ $service->category?->name ?? 'Service' }}</span>
                        @if ($discountPercent)
                            <span class="promo-badge">-{{ $discountPercent }}% PROMO</span>
                        @endif
                    </div>

                    <h1 style="margin:0 0 12px;color:var(--deep);font-size:clamp(1.5rem,3.6vw,2.15rem);line-height:1.2;">
                        {{ $service->title }}
                    </h1>

                    <div class="card">
                        <h2 style="margin:0 0 10px;color:var(--deep);font-size:1.18rem;">Description du service</h2>
                        <p style="margin:0;white-space:pre-line;">{{ $service->description }}</p>
                    </div>

                    <div class="card" style="margin-top:16px;">
                        <h2 style="margin:0 0 6px;color:var(--deep);font-size:1.18rem;">Comment ça se passe ?</h2>
                        <ul class="check-list">
                            <li><span style="color:var(--blue);font-weight:900;">1.</span><span><strong>Décrivez votre besoin</strong> directement dans l’application EDC (avec exemple ou fichier PDF/image si utile).</span></li>
                            <li><span style="color:var(--blue);font-weight:900;">2.</span><span><strong>{{ $effectivePrice ? 'Paiement sécurisé immédiat' : 'Validation de votre devis' }}</strong> par Mobile Money (Wave, Orange, MTN, Moov) ou Carte bancaire.</span></li>
                            <li><span style="color:var(--blue);font-weight:900;">3.</span><span><strong>Réalisation &amp; suivi en temps réel</strong> avec échanges directs sur le Chat EDC jusqu’à livraison.</span></li>
                        </ul>
                    </div>
                </div>

                <aside class="detail-sticky">
                    <div class="card">
                        <div class="muted" style="font-size:.85rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;">
                            Tarif du service
                        </div>
                        <div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;margin-top:6px;">
                            <span style="font-size:1.85rem;font-weight:900;color:var(--deep);">
                                {{ $effectivePrice ? number_format($effectivePrice, 0, ',', ' ').' FCFA' : 'Sur devis' }}
                            </span>
                            @if ($discountPercent && $basePrice)
                                <span class="muted" style="text-decoration:line-through;font-size:1rem;">
                                    {{ number_format($basePrice, 0, ',', ' ') }} FCFA
                                </span>
                            @endif
                        </div>

                        <div style="display:grid;gap:10px;margin-top:18px;">
                            <a class="btn" href="{{ route('site.download') }}" style="width:100%;padding:13px 18px;">
                                Commander dans l’app EDC
                            </a>
                            @if ($whatsappUrl)
                                <a class="btn outline" href="{{ $whatsappUrl }}" target="_blank" rel="noopener" style="width:100%;">
                                    Poser une question sur WhatsApp
                                </a>
                            @endif
                        </div>

                        <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);font-size:.85rem;" class="muted">
                            <div style="font-weight:700;color:var(--deep);margin-bottom:4px;">🔒 Commande &amp; suivi sécurisés</div>
                            <div>Reçu officiel PDF, paiement Mobile Money ou Carte bancaire, et accompagnement dédié EDC.</div>
                        </div>
                    </div>
                </aside>
            </div>

            @if ($relatedServices->isNotEmpty())
                <div style="margin-top:44px;">
                    <div class="section-head">
                        <h2>Autres services numériques</h2>
                        <a class="btn outline" href="{{ route('site.services') }}">Tous les services →</a>
                    </div>
                    <div class="grid">
                        @foreach ($relatedServices as $other)
                            @php($otherImg = $other->imageUrl())
                            <article class="card media-card">
                                <a href="{{ route('site.services.show', $other->slug) }}" style="color:inherit;text-decoration:none;display:flex;flex-direction:column;height:100%;">
                                    <div class="card-media">
                                        @if ($otherImg)
                                            <img src="{{ $otherImg }}" alt="{{ $other->title }}" loading="lazy">
                                        @else
                                            <div class="card-media-placeholder">EDC · Service</div>
                                        @endif
                                    </div>
                                    <div class="card-body">
                                        <div><span class="tag">{{ $other->category?->name ?? 'Service' }}</span></div>
                                        <h3>{{ $other->title }}</h3>
                                        <div class="price">
                                            {{ $other->price ? number_format($other->price, 0, ',', ' ').' FCFA' : 'Sur devis' }}
                                        </div>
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
