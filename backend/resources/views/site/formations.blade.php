@extends('site.layout')

@php($waDigits = ! empty($contact['whatsapp']) ? preg_replace('/\D+/', '', $contact['whatsapp']) : null)

@section('title', 'Formations certifiantes · Excellence Digital Center (EDC)')

@section('content')
    <section class="section">
        <div class="container">
            <h1 style="margin-top:0;color:var(--deep);font-size:clamp(1.5rem,3.6vw,2.15rem);line-height:1.22;">
                Des formations pratiques pour ne plus jamais être bloqué par le numérique
            </h1>
            <p class="muted" style="margin-bottom:22px;max-width:780px;">
                Apprends depuis ton smartphone à ton rythme, bénéficie d’un vrai suivi formateur (visio + messagerie), paie en tranches (Mobile Money / Carte bancaire) dès le 1er versement et repars avec un certificat officiel vérifiable par QR Code.
            </p>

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
                            <p class="muted" style="margin:0;">{{ \Illuminate\Support\Str::limit($formation->description, 150) }}</p>
                            <div class="price">{{ number_format($formation->price, 0, ',', ' ') }} FCFA · {{ $formation->duration }}</div>
                            @if ($formation->min_payment_amount && $formation->min_payment_amount < $formation->price)
                                <div class="muted" style="font-size:.85rem;margin-top:4px;font-weight:600;color:#065f46;">
                                    Paiement en tranches dès {{ number_format($formation->min_payment_amount, 0, ',', ' ') }} FCFA
                                </div>
                            @endif
                            <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;">
                                <a class="btn" href="{{ route('site.download') }}">S’inscrire dans l’app</a>
                                @if (! empty($waDigits))
                                    <a
                                        class="btn outline"
                                        href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode("Bonjour EDC, je souhaite des informations sur la formation « {$formation->title} ».") }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        💬 Question sur WhatsApp
                                    </a>
                                @endif
                            </div>
                            <div style="margin-top:10px;">
                                <a href="{{ route('site.formations.show', $formation->slug) }}" style="font-size:.88rem;font-weight:700;">Voir le programme détaillé →</a>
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
