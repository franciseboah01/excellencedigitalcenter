<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'body', 'action_url', 'type', 'is_published', 'published_at', 'expires_at'])]
class Announcement extends Model
{
    public const TYPE_NEWS = 'actualite';

    public const TYPE_WEBINAR = 'webinaire';

    public const TYPE_OFFER = 'offre';

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
