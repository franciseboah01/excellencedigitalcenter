<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Formation;
use App\Models\HomeBanner;
use App\Models\Service;
use App\Services\ImageSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomeBannerController extends Controller
{
    public function index(): View
    {
        $banners = HomeBanner::query()
            ->with(['formation:id,title,price', 'service:id,title,price'])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.banners.index', [
            'banners' => $banners,
        ]);
    }

    public function create(): View
    {
        return view('admin.banners.form', [
            'banner' => null,
            'formations' => Formation::query()->where('is_active', true)->orderBy('title')->get(['id', 'title', 'price']),
            'services' => Service::query()->where('is_active', true)->orderBy('title')->get(['id', 'title', 'price']),
            'targetLabels' => HomeBanner::TARGET_LABELS,
        ]);
    }

    public function store(Request $request, ImageSanitizer $imageSanitizer): RedirectResponse
    {
        $validated = $this->validateBanner($request);
        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $imageSanitizer->storeSanitizedImage($request->file('image'), 'catalog-images/banners', 'public');
        }

        $banner = HomeBanner::create([
            'title' => trim($validated['title']),
            'subtitle' => filled($validated['subtitle'] ?? null) ? trim((string) $validated['subtitle']) : null,
            'cta_label' => filled($validated['cta_label'] ?? null) ? trim((string) $validated['cta_label']) : 'Découvrir',
            'image_path' => $imagePath,
            'target_type' => $validated['target_type'],
            'formation_id' => $validated['target_type'] === HomeBanner::TARGET_FORMATION ? (int) $validated['formation_id'] : null,
            'service_id' => $validated['target_type'] === HomeBanner::TARGET_SERVICE ? (int) $validated['service_id'] : null,
            'action_url' => $validated['target_type'] === HomeBanner::TARGET_URL ? trim((string) $validated['action_url']) : null,
            'discount_percent' => filled($validated['discount_percent'] ?? null) ? (int) $validated['discount_percent'] : null,
            'starts_at' => filled($validated['starts_at'] ?? null) ? $validated['starts_at'] : null,
            'ends_at' => filled($validated['ends_at'] ?? null) ? $validated['ends_at'] : null,
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        AuditLog::record(
            $request,
            'banner.created',
            AuditLog::CATEGORY_OPERATION,
            "Création de la bannière « {$banner->title} »".($banner->discount_percent ? " (-{$banner->discount_percent}%)" : '').'.',
            $banner,
        );

        return redirect()
            ->route($request->boolean('stay') ? 'admin.banners.create' : 'admin.banners.index')
            ->with('success', 'La bannière a été créée.');
    }

    public function edit(HomeBanner $banner): View
    {
        return view('admin.banners.form', [
            'banner' => $banner,
            'formations' => Formation::query()->orderBy('title')->get(['id', 'title', 'price']),
            'services' => Service::query()->orderBy('title')->get(['id', 'title', 'price']),
            'targetLabels' => HomeBanner::TARGET_LABELS,
        ]);
    }

    public function update(Request $request, HomeBanner $banner, ImageSanitizer $imageSanitizer): RedirectResponse
    {
        $validated = $this->validateBanner($request);
        $imagePath = $banner->image_path;

        if ($request->boolean('remove_image') && is_string($imagePath) && ! str_starts_with($imagePath, 'http')) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            if (is_string($imagePath) && ! str_starts_with($imagePath, 'http')) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $imageSanitizer->storeSanitizedImage($request->file('image'), 'catalog-images/banners', 'public');
        }

        $banner->update([
            'title' => trim($validated['title']),
            'subtitle' => filled($validated['subtitle'] ?? null) ? trim((string) $validated['subtitle']) : null,
            'cta_label' => filled($validated['cta_label'] ?? null) ? trim((string) $validated['cta_label']) : 'Découvrir',
            'image_path' => $imagePath,
            'target_type' => $validated['target_type'],
            'formation_id' => $validated['target_type'] === HomeBanner::TARGET_FORMATION ? (int) $validated['formation_id'] : null,
            'service_id' => $validated['target_type'] === HomeBanner::TARGET_SERVICE ? (int) $validated['service_id'] : null,
            'action_url' => $validated['target_type'] === HomeBanner::TARGET_URL ? trim((string) $validated['action_url']) : null,
            'discount_percent' => filled($validated['discount_percent'] ?? null) ? (int) $validated['discount_percent'] : null,
            'starts_at' => filled($validated['starts_at'] ?? null) ? $validated['starts_at'] : null,
            'ends_at' => filled($validated['ends_at'] ?? null) ? $validated['ends_at'] : null,
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        AuditLog::record(
            $request,
            'banner.updated',
            AuditLog::CATEGORY_OPERATION,
            "Mise à jour de la bannière « {$banner->title} ».",
            $banner,
        );

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'La bannière a été mise à jour.');
    }

    public function destroy(Request $request, HomeBanner $banner): RedirectResponse
    {
        $title = $banner->title;
        $banner->delete();

        AuditLog::record(
            $request,
            'banner.deleted',
            AuditLog::CATEGORY_OPERATION,
            "Suppression de la bannière « {$title} ».",
        );

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'La bannière a été supprimée.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBanner(Request $request): array
    {
        $targetType = (string) $request->input('target_type', HomeBanner::TARGET_FORMATION);

        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
            'target_type' => ['required', Rule::in(array_keys(HomeBanner::TARGET_LABELS))],
            'formation_id' => [
                Rule::requiredIf($targetType === HomeBanner::TARGET_FORMATION),
                'nullable',
                'integer',
                'exists:formations,id',
            ],
            'service_id' => [
                Rule::requiredIf($targetType === HomeBanner::TARGET_SERVICE),
                'nullable',
                'integer',
                'exists:services,id',
            ],
            'action_url' => [
                Rule::requiredIf($targetType === HomeBanner::TARGET_URL),
                'nullable',
                'url:http,https',
                'max:500',
            ],
            'discount_percent' => ['nullable', 'integer', 'min:1', 'max:95'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ], [
            'title.required' => 'Le titre de la bannière est obligatoire.',
            'formation_id.required' => 'Sélectionnez la formation ciblée.',
            'service_id.required' => 'Sélectionnez le service ciblé.',
            'action_url.required' => 'Saisissez le lien externe (https://...).',
            'discount_percent.min' => 'La réduction doit être comprise entre 1 % et 95 %.',
            'discount_percent.max' => 'La réduction doit être comprise entre 1 % et 95 %.',
            'ends_at.after_or_equal' => 'La date de fin doit être postérieure à la date de début.',
        ]);
    }
}
