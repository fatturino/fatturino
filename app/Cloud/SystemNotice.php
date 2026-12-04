<?php

declare(strict_types=1);

namespace App\Cloud;

/**
 * Neutral notice DTO shared into the app shell. Built only at Cloud edges.
 */
final readonly class SystemNotice
{
    public function __construct(
        public string $id,
        public string $level,
        public string $body,
        public ?string $title = null,
        public ?string $actionUrl = null,
        public ?string $actionLabel = null,
        public bool $dismissible = false,
    ) {}

    /**
     * @return array{
     *     id: string,
     *     level: string,
     *     title: string|null,
     *     body: string,
     *     action_url: string|null,
     *     action_label: string|null,
     *     dismissible: bool
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'level' => $this->level,
            'title' => $this->title,
            'body' => $this->body,
            'action_url' => $this->actionUrl,
            'action_label' => $this->actionLabel,
            'dismissible' => $this->dismissible,
        ];
    }
}
