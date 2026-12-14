<?php

namespace Alver\Impro\AiAssistant;

final readonly class PreparedReply
{
    /**
     * @param array{reply: string, link?: array{label: string, href: string}}|null $localReply
     * @param array<int, array{title: string, text: string, url: ?string}> $passages
     */
    public function __construct(
        public ?string $serviceId,
        public ?array $localReply = null,
        public ?string $serviceTitle = null,
        public array $passages = [],
        public ?int $catalogStart = null,
        public bool $compose = false,
    ) {
    }
}
