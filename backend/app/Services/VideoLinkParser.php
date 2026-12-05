<?php

namespace App\Services;

class VideoLinkParser
{
    public const PROVIDER_YOUTUBE = 'youtube';

    public const PROVIDER_VIMEO = 'vimeo';

    /**
     * Parse a YouTube or Vimeo URL and return only the provider and video ID.
     *
     * @return array{provider: string, id: string}|null
     */
    public function parse(?string $rawUrl): ?array
    {
        if (! is_string($rawUrl)) {
            return null;
        }

        $trimmed = trim($rawUrl);
        if ($trimmed === '') {
            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = trim((string) ($parts['path'] ?? ''), '/');
        $query = (string) ($parts['query'] ?? '');

        $youtubeId = $this->extractYouTubeId($host, $path, $query);
        if ($youtubeId !== null) {
            return [
                'provider' => self::PROVIDER_YOUTUBE,
                'id' => $youtubeId,
            ];
        }

        $vimeoId = $this->extractVimeoId($host, $path);
        if ($vimeoId !== null) {
            return [
                'provider' => self::PROVIDER_VIMEO,
                'id' => $vimeoId,
            ];
        }

        return null;
    }

    public function canonicalUrl(?string $provider, ?string $videoId): ?string
    {
        if (! is_string($provider) || ! is_string($videoId) || trim($videoId) === '') {
            return null;
        }

        return match ($provider) {
            self::PROVIDER_YOUTUBE => 'https://www.youtube.com/watch?v='.$videoId,
            self::PROVIDER_VIMEO => 'https://vimeo.com/'.$videoId,
            default => null,
        };
    }

    public function youtubeEmbedUrl(?string $provider, ?string $videoId): ?string
    {
        if ($provider !== self::PROVIDER_YOUTUBE || ! is_string($videoId) || ! $this->isValidYouTubeId($videoId)) {
            return null;
        }

        return 'https://www.youtube-nocookie.com/embed/'.$videoId.'?rel=0&modestbranding=1';
    }

    private function extractYouTubeId(string $host, string $path, string $query): ?string
    {
        $segments = $path === '' ? [] : explode('/', $path);

        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $candidate = $segments[0] ?? '';

            return $this->isValidYouTubeId($candidate) ? $candidate : null;
        }

        $youtubeHosts = [
            'youtube.com',
            'www.youtube.com',
            'm.youtube.com',
            'music.youtube.com',
            'youtube-nocookie.com',
            'www.youtube-nocookie.com',
        ];

        if (! in_array($host, $youtubeHosts, true)) {
            return null;
        }

        if ($path === 'watch' && $query !== '') {
            parse_str($query, $queryParams);
            $candidate = is_string($queryParams['v'] ?? null) ? $queryParams['v'] : '';

            return $this->isValidYouTubeId($candidate) ? $candidate : null;
        }

        if (count($segments) >= 2 && in_array($segments[0], ['embed', 'shorts', 'live', 'v'], true)) {
            $candidate = $segments[1];

            return $this->isValidYouTubeId($candidate) ? $candidate : null;
        }

        return null;
    }

    private function extractVimeoId(string $host, string $path): ?string
    {
        $segments = $path === '' ? [] : explode('/', $path);

        if ($host === 'player.vimeo.com') {
            if (count($segments) >= 2 && $segments[0] === 'video' && $this->isValidVimeoId($segments[1])) {
                return $segments[1];
            }

            return null;
        }

        if (! in_array($host, ['vimeo.com', 'www.vimeo.com'], true)) {
            return null;
        }

        if (count($segments) === 1 && $this->isValidVimeoId($segments[0])) {
            return $segments[0];
        }

        // /channels/{channel}/{id}, /groups/{group}/videos/{id}, /manage/videos/{id}, /ondemand/{name}/{id}
        if (count($segments) >= 2) {
            $last = $segments[count($segments) - 1];
            $prev = $segments[count($segments) - 2];

            if ($this->isValidVimeoId($last) && in_array($segments[0], ['channels', 'groups', 'manage', 'ondemand'], true)) {
                return $last;
            }

            // /123456789/abcdef1234 (unlisted Vimeo hash)
            if (count($segments) === 2 && $this->isValidVimeoId($prev) && preg_match('/^[A-Za-z0-9]{6,20}$/', $last) === 1) {
                return $prev;
            }
        }

        return null;
    }

    private function isValidYouTubeId(string $id): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1;
    }

    private function isValidVimeoId(string $id): bool
    {
        return preg_match('/^\d{5,15}$/', $id) === 1;
    }
}

