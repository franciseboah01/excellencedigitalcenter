<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseResource;
use App\Models\Formation;
use App\Services\CourseHtmlSanitizer;
use App\Services\ImageSanitizer;
use App\Services\VideoLinkParser;
use App\Support\SqlSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseResourceController extends Controller
{
    public function index(Request $request): View
    {
        $formationId = $request->integer('formation_id') ?: null;
        $section = $request->string('section')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('search')->trim()->toString();
        $assignedIds = $request->user()->isInstructor() ? $request->user()->assignedFormationIds() : null;

        $resources = CourseResource::query()
            ->with('formation:id,title')
            ->when($assignedIds !== null, fn ($query) => $query->whereIn('formation_id', $assignedIds))
            ->when($formationId !== null, fn ($query) => $query->where('formation_id', $formationId))
            ->when(array_key_exists($section, CourseResource::SECTION_LABELS), fn ($query) => $query->where('section', $section))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($search !== '', fn ($query) => $query->where('title', 'like', SqlSearch::containsPattern($search)))
            ->orderBy('formation_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.courses.index', [
            'resources' => $resources,
            'formations' => Formation::query()
                ->when($assignedIds !== null, fn ($q) => $q->whereIn('id', $assignedIds))
                ->orderBy('title')
                ->get(['id', 'title']),
            'selectedFormationId' => $formationId,
            'selectedSection' => $section,
            'selectedStatus' => $status,
            'search' => $search,
            'sectionLabels' => CourseResource::SECTION_LABELS,
        ]);
    }

    public function create(Request $request): View
    {
        $assignedIds = $request->user()->isInstructor() ? $request->user()->assignedFormationIds() : null;

        return view('admin.courses.form', [
            'resource' => null,
            'formations' => Formation::query()
                ->when($assignedIds !== null, fn ($q) => $q->whereIn('id', $assignedIds))
                ->orderBy('title')
                ->get(['id', 'title']),
            'sectionLabels' => CourseResource::SECTION_LABELS,
            'defaultFormationId' => $request->integer('formation_id') ?: null,
        ]);
    }

    public function store(Request $request, CourseHtmlSanitizer $htmlSanitizer, VideoLinkParser $videoLinkParser): RedirectResponse
    {
        $validated = $this->validateResource($request, $videoLinkParser);
        $this->authorizeFormation($request, (int) $validated['formation_id']);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('course-resources', 'local');
        }

        $contentHtml = in_array($validated['section'], [CourseResource::SECTION_COURSE, CourseResource::SECTION_EXERCISE], true)
            ? $htmlSanitizer->sanitize($validated['content_html'] ?? null)
            : null;

        $supportsVideo = in_array($validated['section'], [CourseResource::SECTION_LESSON, CourseResource::SECTION_COURSE], true);
        $parsedVideo = $supportsVideo ? $videoLinkParser->parse($validated['video_url'] ?? null) : null;

        CourseResource::create([
            'formation_id' => $validated['formation_id'],
            'section' => $validated['section'],
            'title' => trim($validated['title']),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'content_html' => $contentHtml,
            'duration' => filled($validated['duration'] ?? null) ? trim((string) $validated['duration']) : null,
            'video_provider' => $parsedVideo['provider'] ?? null,
            'video_id' => $parsedVideo['id'] ?? null,
            'resource_url' => $validated['section'] === CourseResource::SECTION_LESSON
                ? null
                : (filled($validated['resource_url'] ?? null) ? trim((string) $validated['resource_url']) : null),
            'file_path' => $filePath,
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()
            ->route($request->boolean('stay') ? 'admin.courses.create' : 'admin.courses.index', ['formation_id' => $validated['formation_id']])
            ->with('success', 'La ressource pédagogique a été ajoutée.');
    }

    public function preview(Request $request, CourseResource $course): View
    {
        $this->authorizeFormation($request, (int) $course->formation_id);
        $course->loadMissing('formation:id,title');

        return view('admin.courses.preview', [
            'resource' => $course,
        ]);
    }

    public function uploadEditorImage(Request $request, ImageSanitizer $imageSanitizer): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:6144'],
        ], [
            'image.required' => 'Sélectionnez une image.',
            'image.image' => 'Le fichier doit être une image (JPG, PNG ou WebP).',
            'image.max' => 'L’image ne doit pas dépasser 6 Mo.',
        ]);

        $path = $imageSanitizer->storeSanitizedImage($request->file('image'), 'catalog-images/course-editor', 'public');

        return response()->json([
            'url' => '/storage/'.ltrim($path, '/'),
        ], 201);
    }

    public function edit(Request $request, CourseResource $course): View
    {
        $this->authorizeFormation($request, (int) $course->formation_id);
        $assignedIds = $request->user()->isInstructor() ? $request->user()->assignedFormationIds() : null;

        return view('admin.courses.form', [
            'resource' => $course,
            'formations' => Formation::query()
                ->when($assignedIds !== null, fn ($q) => $q->whereIn('id', $assignedIds))
                ->orderBy('title')
                ->get(['id', 'title']),
            'sectionLabels' => CourseResource::SECTION_LABELS,
            'defaultFormationId' => $course->formation_id,
        ]);
    }

    public function update(Request $request, CourseResource $course, CourseHtmlSanitizer $htmlSanitizer, VideoLinkParser $videoLinkParser): RedirectResponse
    {
        $this->authorizeFormation($request, (int) $course->formation_id);
        $validated = $this->validateResource($request, $videoLinkParser);
        $this->authorizeFormation($request, (int) $validated['formation_id']);

        $filePath = $course->file_path;
        if ($request->boolean('remove_file') && is_string($filePath) && $filePath !== '') {
            Storage::disk('local')->delete($filePath);
            $filePath = null;
        }

        if ($request->hasFile('file')) {
            if (is_string($filePath) && $filePath !== '') {
                Storage::disk('local')->delete($filePath);
            }
            $filePath = $request->file('file')->store('course-resources', 'local');
        }

        $supportsEditor = in_array($validated['section'], [CourseResource::SECTION_COURSE, CourseResource::SECTION_EXERCISE], true);
        $contentHtml = $supportsEditor
            ? $htmlSanitizer->sanitize($validated['content_html'] ?? null)
            : $course->content_html;

        $supportsVideo = in_array($validated['section'], [CourseResource::SECTION_LESSON, CourseResource::SECTION_COURSE], true);
        if ($supportsVideo) {
            $parsedVideo = $videoLinkParser->parse($validated['video_url'] ?? null);
            $videoProvider = $parsedVideo['provider'] ?? null;
            $videoId = $parsedVideo['id'] ?? null;
        } else {
            $videoProvider = $course->video_provider;
            $videoId = $course->video_id;
        }

        $course->update([
            'formation_id' => $validated['formation_id'],
            'section' => $validated['section'],
            'title' => trim($validated['title']),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'content_html' => $contentHtml,
            'duration' => filled($validated['duration'] ?? null) ? trim((string) $validated['duration']) : null,
            'video_provider' => $videoProvider,
            'video_id' => $videoId,
            'resource_url' => $validated['section'] === CourseResource::SECTION_LESSON
                ? null
                : (filled($validated['resource_url'] ?? null) ? trim((string) $validated['resource_url']) : null),
            'file_path' => $filePath,
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()
            ->route('admin.courses.index', ['formation_id' => $validated['formation_id']])
            ->with('success', 'La ressource pédagogique a été mise à jour.');
    }

    public function destroy(Request $request, CourseResource $course): RedirectResponse
    {
        $this->authorizeFormation($request, (int) $course->formation_id);
        if (is_string($course->file_path) && $course->file_path !== '') {
            Storage::disk('local')->delete($course->file_path);
        }

        $course->delete();

        return redirect()
            ->route('admin.courses.index')
            ->with('success', 'La ressource pédagogique a été supprimée.');
    }

    private function authorizeFormation(Request $request, int $formationId): void
    {
        if ($request->user()->isInstructor() && ! in_array($formationId, $request->user()->assignedFormationIds(), true)) {
            abort(403, 'Cette formation ne vous est pas assignée.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateResource(Request $request, VideoLinkParser $videoLinkParser): array
    {
        $supportsVideo = in_array(
            $request->string('section')->trim()->toString(),
            [CourseResource::SECTION_LESSON, CourseResource::SECTION_COURSE],
            true
        );

        return $request->validate([
            'formation_id' => ['required', 'integer', 'exists:formations,id'],
            'section' => ['required', Rule::in(array_keys(CourseResource::SECTION_LABELS))],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'content_html' => ['nullable', 'string', 'max:500000'],
            'duration' => ['nullable', 'string', 'max:60'],
            'video_url' => [
                'nullable',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail) use ($supportsVideo, $videoLinkParser): void {
                    if (! $supportsVideo || ! is_string($value) || trim($value) === '') {
                        return;
                    }

                    if ($videoLinkParser->parse($value) === null) {
                        $fail('Le lien vidéo doit être une URL YouTube ou Vimeo valide (ex. https://www.youtube.com/watch?v=... ou https://vimeo.com/...).');
                    }
                },
            ],
            'resource_url' => ['nullable', 'url:http,https', 'max:2048'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,mp4,webm,mov', 'max:10240'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ], [
            'formation_id.required' => 'Sélectionnez une formation.',
            'section.required' => 'Sélectionnez une section (Cours, Vidéo, Fiche / Support ou Exercice / TP).',
            'title.required' => 'Le titre est obligatoire.',
            'resource_url.url' => 'Saisissez un lien valide commençant par http:// ou https://.',
            'file.mimes' => 'Formats acceptés : PDF, Word, PowerPoint, Excel, ZIP ou vidéo (MP4, WebM, MOV).',
            'file.max' => 'Le fichier ne doit pas dépasser 10 Mo.',
        ]);
    }
}
