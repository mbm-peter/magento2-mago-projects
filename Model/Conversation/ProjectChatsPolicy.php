<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Conversation;

use MadeByMouses\MagoProjects\Model\Feature;
use MadeByMouses\MagoProjects\Model\Project\StateReader;
use MagoAssistant\Mago\Api\Conversation\ConversationPolicyInterface;

/**
 * Chats that belong to a project are left out of the normal Mago history. They are listed in the
 * Projects workspace instead, which does not use this list.
 *
 * Unlike archiving, this follows the "Enable Projects" setting: with projects switched off there is
 * no workspace to find those chats in, so the history shows them again. Nothing is frozen; a chat
 * in a project stays writable.
 */
class ProjectChatsPolicy implements ConversationPolicyInterface
{
    public function __construct(
        private readonly StateReader $state,
        private readonly Feature $feature
    ) {
    }

    public function filterListed(array $conversationIds, int $adminUserId): array
    {
        if (!$this->feature->isEnabled()) {
            return $conversationIds;
        }

        $inProject = array_flip($this->state->inProjectAmong($conversationIds));

        return array_values(array_filter(
            $conversationIds,
            static fn (int $id): bool => !isset($inProject[$id])
        ));
    }

    public function assertWritable(int $conversationId, int $adminUserId): void
    {
    }
}
