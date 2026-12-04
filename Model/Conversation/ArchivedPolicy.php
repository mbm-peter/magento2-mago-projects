<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Conversation;

use MadeByMouses\MagoProjects\Model\Project\StateReader;
use MagoAssistant\Mago\Api\Conversation\ConversationNotWritableException;
use MagoAssistant\Mago\Api\Conversation\ConversationPolicyInterface;

/**
 * Archived conversations are hidden from the history and cannot be continued.
 *
 * Not behind the "Enable Projects" setting: anything archived stays hidden and read-only even when
 * the setting is switched off again.
 */
class ArchivedPolicy implements ConversationPolicyInterface
{
    public function __construct(private readonly StateReader $state)
    {
    }

    public function filterListed(array $conversationIds, int $adminUserId): array
    {
        $archived = array_flip($this->state->archivedAmong($conversationIds));

        return array_values(array_filter(
            $conversationIds,
            static fn (int $id): bool => !isset($archived[$id])
        ));
    }

    public function assertWritable(int $conversationId, int $adminUserId): void
    {
        if ($this->state->archivedAmong([$conversationId]) !== []) {
            throw new ConversationNotWritableException(
                (string)__('This chat is archived. Restore it to continue.')
            );
        }
    }
}
