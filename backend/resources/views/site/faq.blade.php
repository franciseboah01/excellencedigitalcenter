@extends('site.layout')

@section('title', 'Foire aux questions (FAQ) · Excellence Digital Center')

@section('content')
    <section class="section">
        <div class="container" style="max-width: 880px;">
            <h1 style="margin-top:0;color:var(--deep);">Foire aux questions (FAQ)</h1>
            <p class="muted" style="margin-bottom:26px;">Retrouvez les réponses aux questions les plus fréquentes sur les inscriptions, paiements, cours et certificats EDC.</p>

            @forelse ($groupedFaqs as $category => $items)
                <h2 style="color:var(--blue);font-size:1.25rem;margin:26px 0 12px;">{{ $category }}</h2>
                @foreach ($items as $faq)
                    <details class="faq-item">
                        <summary>{{ $faq->question }}</summary>
                        <p style="white-space:pre-line;">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            @empty
                <div class="card muted">La FAQ est en cours de préparation. Contactez-nous pour toute question !</div>
            @endforelse
        </div>
    </section>
@endsection
