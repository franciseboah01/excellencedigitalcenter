@extends('site.layout')

@section('title', 'Blog · Excellence Digital Center')

@section('content')
    <section class="section">
        <div class="container">
            <h1 style="margin-top:0;color:var(--deep);">Blog EDC</h1>
            <p class="muted" style="margin-bottom:24px;">Articles, guides pratiques et actualités autour du numérique et de nos formations.</p>

            <div class="grid">
                @forelse ($posts as $post)
                    <article class="card">
                        @if ($post->cover_image)
                            <img src="{{ $post->cover_image }}" alt="{{ $post->title }}" style="width:100%;height:170px;object-fit:cover;border-radius:10px;margin-bottom:12px;">
                        @endif
                        <div class="muted" style="font-size:.82rem;">{{ $post->published_at?->format('d/m/Y') }}</div>
                        <h3><a href="{{ route('site.blog.show', $post->slug) }}">{{ $post->title }}</a></h3>
                        <p class="muted" style="margin:0 0 12px;">{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body), 130) }}</p>
                        <a href="{{ route('site.blog.show', $post->slug) }}" style="font-weight:700;">Lire la suite →</a>
                    </article>
                @empty
                    <div class="card muted">Aucun article publié pour le moment.</div>
                @endforelse
            </div>

            <div style="margin-top:24px;">{{ $posts->links() }}</div>
        </div>
    </section>
@endsection
