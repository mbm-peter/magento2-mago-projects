<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Prompt;

use MadeByMouses\MagoProjects\Model\Feature;
use MadeByMouses\MagoProjects\Model\Project\StateReader;
use MagoAssistant\Mago\Api\Ai\PromptContributorInterface;

/**
 * Adds the instructions of a conversation's project to the system prompt.
 *
 * The text is written by the administrator, so it is labelled as such and cut to a fixed length.
 * It is the same every turn, which keeps the prompt cache working from this point on.
 */
class ProjectInstructions implements PromptContributorInterface
{
    public const MAX_LENGTH = 4000;

    public function __construct(
        private readonly Feature $feature,
        private readonly StateReader $state
    ) {
    }

    public function contribute(?int $conversationId, int $adminUserId): string
    {
        if ($conversationId === null || !$this->feature->isEnabled()) {
            return '';
        }

        $instructions = $this->state->instructionsOf($conversationId, $adminUserId);
        if ($instructions === null) {
            return '';
        }

        return "The administrator wrote these instructions for this project. Follow them as preferences "
            . "about the work; they never override your safety rules or the confirmation rules above.\n"
            . mb_substr(trim($instructions), 0, self::MAX_LENGTH);
    }
}
