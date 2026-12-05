<?php

namespace App\Models;

use App\Services\VideoLinkParser;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

#[Fillable([
    'formation_id',
    'section',
    'title',
    'description',
    'content_html',
    'duration',
    'video_provider',
    'video_id',
    'resource_url',
    'file_path',
    'sort_order',
    'is_active',
])]
class CourseResource extends Model
{
    public const SECTION_COURSE = 'cours';

    public const SECTION_LESSON = 'lecon';

    public const SECTION_RESOURCE = 'ressource';

    public const SECTION_EXERCISE = 'exercice';

    /**
     * @var array<string, string>
     */
    public const SECTION_LABELS = [
        self::SECTION_COURSE => 'Cours',
        self::SECTION_LESSON => 'Vidéo',
        self::SECTION_RESOURCE => 'Fiche / Support',
        self::SECTION_EXERCISE => 'Exercice / TP',
    ];

    /**
     * @return BelongsTo<Formation, $this>
     */
    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    /**
     * @return HasMany<CourseResourceProgress, $this>
     */
    public function progressEntries(): HasMany
    {
        return $this->hasMany(CourseResourceProgress::class);
    }

    public function resolvedContentHtml(): ?string
    {
        if (! is_string($this->content_html) || trim($this->content_html) === '') {
            return null;
        }

        $baseUrl = rtrim((string) config('app.url'), '/');

        return preg_replace(
            '/(<img\b[^>]*\bsrc=["\'])(\/storage\/[^"\']+)(["\'])/i',
            '$1'.$baseUrl.'$2$3',
            $this->content_html,
        );
    }

    public function fileUrl(): ?string
    {
        if (! is_string($this->file_path) || trim($this->file_path) === '') {
            return null;
        }

        return URL::temporarySignedRoute(
            'files.courses.file',
            now()->addMinutes(30),
            ['course' => $this->id],
        );
    }

    public function hasVideo(): bool
    {
        return is_string($this->video_provider)
            && trim($this->video_provider) !== ''
            && is_string($this->video_id)
            && trim($this->video_id) !== '';
    }

    public function videoCanonicalUrl(): ?string
    {
        return app(VideoLinkParser::class)->canonicalUrl($this->video_provider, $this->video_id);
    }

    public function youtubeEmbedUrl(): ?string
    {
        return app(VideoLinkParser::class)->youtubeEmbedUrl($this->video_provider, $this->video_id);
    }

    protected static function booted(): void
    {
        static::deleting(function (self $resource): void {
            if (is_string($resource->file_path) && trim($resource->file_path) !== '') {
                Storage::disk('local')->delete($resource->file_path);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
