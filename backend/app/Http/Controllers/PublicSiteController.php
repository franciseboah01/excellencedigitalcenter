<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\FaqItem;
use App\Models\Formation;
use App\Models\Module;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        return view('site.home', [
            'contact' => AppSetting::contactSettings(),
            'services' => Service::query()
                ->where('is_active', true)
                ->whereHas('category', fn ($q) => $q->where('is_active', true))
                ->with('category:id,name')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->limit(6)
                ->get(),
            'formations' => Formation::query()
                ->where('is_active', true)
                ->whereHas('module', fn ($q) => $q->where('is_active', true))
                ->with('module:id,name')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->limit(6)
                ->get(),
            'posts' => BlogPost::query()
                ->where('is_published', true)
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(3)
                ->get(),
            'faqs' => FaqItem::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->limit(4)
                ->get(),
            'stats' => [
                'formations' => Formation::query()->where('is_active', true)->count(),
                'services' => Service::query()->where('is_active', true)->count(),
                'clients' => User::query()->where('role', User::ROLE_CLIENT)->count(),
            ],
        ]);
    }

    public function services(Request $request): View
    {
        $categoryId = $request->integer('category_id') ?: null;

        return view('site.services', [
            'contact' => AppSetting::contactSettings(),
            'categories' => Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'selectedCategoryId' => $categoryId,
            'services' => Service::query()
                ->where('is_active', true)
                ->whereHas('category', fn ($q) => $q->where('is_active', true))
                ->when($categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
                ->with('category:id,name')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function formations(Request $request): View
    {
        $moduleId = $request->integer('module_id') ?: null;

        return view('site.formations', [
            'contact' => AppSetting::contactSettings(),
            'modules' => Module::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'selectedModuleId' => $moduleId,
            'formations' => Formation::query()
                ->where('is_active', true)
                ->whereHas('module', fn ($q) => $q->where('is_active', true))
                ->when($moduleId !== null, fn ($q) => $q->where('module_id', $moduleId))
                ->with('module:id,name')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function blog(): View
    {
        return view('site.blog', [
            'contact' => AppSetting::contactSettings(),
            'posts' => BlogPost::query()
                ->where('is_published', true)
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->paginate(9),
        ]);
    }

    public function blogShow(string $slug): View
    {
        $post = BlogPost::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return view('site.blog-show', [
            'contact' => AppSetting::contactSettings(),
            'post' => $post,
        ]);
    }

    public function faq(): View
    {
        $items = FaqItem::query()
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('category');

        return view('site.faq', [
            'contact' => AppSetting::contactSettings(),
            'groupedFaqs' => $items,
        ]);
    }

    public function about(): View
    {
        return view('site.about', [
            'contact' => AppSetting::contactSettings(),
        ]);
    }

    public function accountDeletion(): View
    {
        return view('site.account-deletion', [
            'contact' => AppSetting::contactSettings(),
        ]);
    }

    public function contact(): View
    {
        return view('site.contact', [
            'contact' => AppSetting::contactSettings(),
        ]);
    }

    public function download(): View
    {
        return view('site.download', [
            'contact' => AppSetting::contactSettings(),
        ]);
    }

    public function legal(string $page): View
    {
        $titles = [
            'mentions-legales' => 'Mentions légales',
            'cgu' => 'Conditions générales d’utilisation (CGU)',
            'confidentialite' => 'Politique de confidentialité',
        ];

        abort_unless(array_key_exists($page, $titles), 404);

        return view('site.legal', [
            'contact' => AppSetting::contactSettings(),
            'page' => $page,
            'pageTitle' => $titles[$page],
        ]);
    }
}
