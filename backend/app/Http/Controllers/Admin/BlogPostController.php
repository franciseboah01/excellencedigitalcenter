<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BlogPost;
use App\Support\SqlSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BlogPostController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $posts = BlogPost::query()
            ->when($search !== '', fn ($q) => $q->where('title', 'like', SqlSearch::containsPattern($search)))
            ->when($status === 'published', fn ($q) => $q->where('is_published', true))
            ->when($status === 'draft', fn ($q) => $q->where('is_published', false))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.blog.index', [
            'posts' => $posts,
            'search' => $search,
            'selectedStatus' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.blog.form', ['post' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePost($request);
        $isPublished = (bool) $validated['is_published'];

        $post = BlogPost::create([
            'title' => trim($validated['title']),
            'slug' => $validated['slug'],
            'excerpt' => filled($validated['excerpt'] ?? null) ? trim((string) $validated['excerpt']) : null,
            'body' => trim($validated['body']),
            'cover_image' => filled($validated['cover_image'] ?? null) ? trim((string) $validated['cover_image']) : null,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
        ]);

        AuditLog::record($request, 'blog.created', AuditLog::CATEGORY_OPERATION, "Création de l’article « {$post->title} ».", $post);

        return redirect()
            ->route($request->boolean('stay') ? 'admin.blog.create' : 'admin.blog.index')
            ->with('success', 'L’article a été enregistré.');
    }

    public function edit(BlogPost $blog): View
    {
        return view('admin.blog.form', ['post' => $blog]);
    }

    public function update(Request $request, BlogPost $blog): RedirectResponse
    {
        $validated = $this->validatePost($request, $blog);
        $isPublished = (bool) $validated['is_published'];

        $blog->update([
            'title' => trim($validated['title']),
            'slug' => $validated['slug'],
            'excerpt' => filled($validated['excerpt'] ?? null) ? trim((string) $validated['excerpt']) : null,
            'body' => trim($validated['body']),
            'cover_image' => filled($validated['cover_image'] ?? null) ? trim((string) $validated['cover_image']) : null,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($blog->published_at ?? now()) : null,
        ]);

        AuditLog::record($request, 'blog.updated', AuditLog::CATEGORY_OPERATION, "Mise à jour de l’article « {$blog->title} ».", $blog);

        return redirect()
            ->route('admin.blog.index')
            ->with('success', 'L’article a été mis à jour.');
    }

    public function destroy(Request $request, BlogPost $blog): RedirectResponse
    {
        $title = $blog->title;
        $blog->delete();

        AuditLog::record($request, 'blog.deleted', AuditLog::CATEGORY_OPERATION, "Suppression de l’article « {$title} ».");

        return redirect()
            ->route('admin.blog.index')
            ->with('success', 'L’article a été supprimé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePost(Request $request, ?BlogPost $post = null): array
    {
        $rawSlug = trim((string) $request->input('slug', ''));
        $request->merge([
            'slug' => Str::slug($rawSlug !== '' ? $rawSlug : (string) $request->input('title', '')),
        ]);

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('blog_posts', 'slug')->ignore($post?->id)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'cover_image' => ['nullable', 'url:http,https', 'max:2048'],
            'is_published' => ['required', 'boolean'],
        ], [
            'title.required' => 'Le titre de l’article est obligatoire.',
            'slug.unique' => 'Ce slug est déjà utilisé par un autre article.',
            'body.required' => 'Le contenu de l’article est obligatoire.',
            'cover_image.url' => 'L’URL de l’image de couverture doit commencer par https://.',
        ]);
    }
}
