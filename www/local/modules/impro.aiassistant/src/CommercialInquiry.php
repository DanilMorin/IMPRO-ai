<?php

namespace Alver\Impro\AiAssistant;

final readonly class CommercialInquiry
{
    public function __construct(
        public string $question,
        public ?string $otherQuestion,
        public bool $asksPrice,
        public bool $asksDuration,
        public bool $asksLink,
    ) {
    }

    public function hasIntent(): bool
    {
        return $this->asksPrice || $this->asksDuration || $this->asksLink;
    }
}
