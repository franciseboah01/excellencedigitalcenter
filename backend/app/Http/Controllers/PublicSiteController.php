<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\FaqItem;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\HomeBanner;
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
                ->withCount([
                    'resources as courses_count' => fn ($q) => $q->where('is_active', true),
                    'quizzes as quizzes_count' => fn ($q) => $q->where('is_active', true),
                ])
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function formationShow(string $slug): View
    {
        $formation = Formation::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('module', fn ($q) => $q->where('is_active', true))
            ->with([
                'module:id,name,slug',
                'resources' => fn ($q) => $q
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->select([
                        'id',
                        'formation_id',
                        'section',
                        'title',
                        'duration',
                        'video_provider',
                        'video_id',
                        'file_path',
                        'sort_order',
                    ]),
            ])
            ->withCount([
                'resources as courses_count' => fn ($q) => $q->where('is_active', true),
                'quizzes as quizzes_count' => fn ($q) => $q->where('is_active', true),
                'enrollments as learners_count' => fn ($q) => $q->where('status', FormationEnrollment::STATUS_APPROVED),
            ])
            ->firstOrFail();

        $promo = HomeBanner::activePromoForFormation((int) $formation->id);
        $basePrice = (int) $formation->price;
        $discountPercent = ($promo !== null && $promo->discount_percent > 0 && $basePrice > 0)
            ? (int) $promo->discount_percent
            : null;
        $effectivePrice = $discountPercent !== null
            ? HomeBanner::discountedPrice($basePrice, $discountPercent)
            : $basePrice;

        $related = Formation::query()
            ->where('is_active', true)
            ->where('id', '!=', $formation->id)
            ->whereHas('module', fn ($q) => $q->where('is_active', true))
            ->with('module:id,name')
            ->orderByRaw('CASE WHEN module_id = ? THEN 0 ELSE 1 END', [$formation->module_id])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->limit(3)
            ->get();

        return view('site.formation-show', [
            'contact' => AppSetting::contactSettings(),
            'formation' => $formation,
            'effectivePrice' => $effectivePrice,
            'basePrice' => $basePrice,
            'discountPercent' => $discountPercent,
            'relatedFormations' => $related,
        ]);
    }

    public function serviceShow(string $slug): View
    {
        $service = Service::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->with('category:id,name,slug')
            ->firstOrFail();

        $promo = HomeBanner::activePromoForService((int) $service->id);
        $basePrice = $service->price !== null ? (int) $service->price : null;
        $discountPercent = ($promo !== null && $promo->discount_percent > 0 && $basePrice !== null && $basePrice > 0)
            ? (int) $promo->discount_percent
            : null;
        $effectivePrice = ($discountPercent !== null && $basePrice !== null)
            ? HomeBanner::discountedPrice($basePrice, $discountPercent)
            : $basePrice;

        $related = Service::query()
            ->where('is_active', true)
            ->where('id', '!=', $service->id)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->with('category:id,name')
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$service->category_id])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->limit(3)
            ->get();

        return view('site.service-show', [
            'contact' => AppSetting::contactSettings(),
            'service' => $service,
            'effectivePrice' => $effectivePrice,
            'basePrice' => $basePrice,
            'discountPercent' => $discountPercent,
            'relatedServices' => $related,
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
