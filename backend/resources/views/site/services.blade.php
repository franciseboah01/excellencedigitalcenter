@extends('site.layout')

@php($waDigits = ! empty($contact['whatsapp']) ? preg_replace('/\D+/', '', $contact['whatsapp']) : null)

@section('title', 'Services numériques sur mesure · Excellence Digital Center (EDC)')

@section('content')
    <section class="section">
        <div class="container">
            <h1 style="margin-top:0;color:var(--deep);font-size:clamp(1.5rem,3.6vw,2.15rem);line-height:1.22;">
                Des solutions digitales qui donnent à votre activité la crédibilité qu’elle mérite
            </h1>
            <p class="muted" style="margin-bottom:20px;max-width:780px;">
                Sites web, applications mobiles, outils Excel automatisés et solutions numériques — commandez simplement, suivez l’avancement en temps réel et réglez de façon transparente.
            </p>

            <div class="card" style="background:#eff6ff;border-color:#bfdbfe;margin-bottom:22px;padding:18px 20px;">
                <strong style="display:block;color:var(--deep);margin-bottom:6px;font-size:1.02rem;">Notre meilleure preuve ? Vous y êtes.</strong>
                <p style="margin:0;color:var(--text);font-size:.94rem;">
                    Nous ne vendons pas de belles paroles : nous avons conçu et déployé nous-mêmes toute la plateforme Excellence Digital Center (site web, espace d’administration, application mobile Android et paiements automatisés). C’est ce même niveau de sérieux que nous mettons au service de votre projet.
                </p>
            </div>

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
                            <p class="muted" style="margin:0;">{{ \Illuminate\Support\Str::limit($service->description, 150) }}</p>
                            <div class="price">
                                {{ $service->price ? number_format($service->price, 0, ',', ' ').' FCFA' : 'Sur devis' }}
                            </div>
                            <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;">
                                <a class="btn" href="{{ route('site.download') }}">Commander dans l’app</a>
                                @if (! empty($waDigits))
                                    <a
                                        class="btn outline"
                                        href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode("Bonjour EDC, je souhaite un devis pour le service « {$service->title} ».") }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        💬 Devis rapide WhatsApp
                                    </a>
                                @endif
                            </div>
                            <div style="margin-top:10px;">
                                <a href="{{ route('site.services.show', $service->slug) }}" style="font-size:.88rem;font-weight:700;">Voir le détail →</a>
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
