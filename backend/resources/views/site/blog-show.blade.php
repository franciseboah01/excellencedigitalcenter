@extends('site.layout')

@section('title', $post->title.' · Blog EDC')

@section('content')
    <section class="section">
        <div class="container" style="max-width: 820px;">
            <a href="{{ route('site.blog.index') }}" style="font-weight:700;">← Retour au blog</a>
            <article class="card" style="margin-top:16px;padding:30px;">
                <div class="muted" style="font-size:.88rem;">Publié le {{ $post->published_at?->format('d/m/Y') }}</div>
                <h1 style="margin:8px 0 16px;color:var(--deep);">{{ $post->title }}</h1>
                @if ($post->cover_image)
                    <img src="{{ $post->cover_image }}" alt="{{ $post->title }}" style="width:100%;max-height:340px;object-fit:cover;border-radius:12px;margin-bottom:20px;">
                @endif
                <div style="white-space:pre-line;font-size:1.03rem;">{{ $post->body }}</div>
            </article>
        </div>
    </section>
@endsection
