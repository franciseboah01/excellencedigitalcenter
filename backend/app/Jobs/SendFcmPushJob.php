<?php

namespace App\Jobs;

use App\Services\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendFcmPushJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  list<string>  $tokens
     */
    public function __construct(
        public readonly array $tokens,
        public readonly string $title,
        public readonly string $body,
        public readonly string $category = 'general',
    ) {}

    public function handle(NotificationDispatcher $dispatcher): void
    {
        $dispatcher->deliverFcmNow($this->tokens, $this->title, $this->body, $this->category);
    }
}
