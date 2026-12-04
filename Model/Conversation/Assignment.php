<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Conversation;

use MadeByMouses\MagoProjects\Api\ConversationAssignmentInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Writes only mago_conversation_state. Mago's own conversation row is never updated, so moving or
 * archiving a chat does not restart its retention clock (updated_at is ON UPDATE CURRENT_TIMESTAMP).
 *
 * The list reads Mago's table directly rather than through ConversationRepositoryInterface: Mago's list
 * goes through the conversation policies, which hide exactly the archived chats this one has to show.
 */
class Assignment implements ConversationAssignmentInterface
{
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    public function moveToProject(int $conversationId, int $adminUserId, ?int $projectId): void
    {
        $this->assertOwnsConversation($conversationId, $adminUserId);

        if ($projectId !== null) {
            $connection = $this->resource->getConnection();
            $archivedAt = $connection->fetchRow(
                $connection->select()
                    ->from($this->resource->getTableName('mago_project'), ['archived_at'])
                    ->where('entity_id = ?', $projectId)
                    ->where('owner_admin_user_id = ?', $adminUserId)
            );
            if (!is_array($archivedAt)) {
                throw new NoSuchEntityException(__('This project does not exist.'));
            }
            if ($archivedAt['archived_at'] !== null) {
                throw new LocalizedException(__('Restore the project before you move a chat into it.'));
            }
        }

        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName('mago_conversation_state'),
            ['conversation_id' => $conversationId, 'project_id' => $projectId],
            ['project_id']
        );
        $this->dropEmptyState($conversationId);
    }

    public function archive(int $conversationId, int $adminUserId): void
    {
        $this->assertOwnsConversation($conversationId, $adminUserId);

        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName('mago_conversation_state'),
            ['conversation_id' => $conversationId, 'archived_at' => new Expression('CURRENT_TIMESTAMP')],
            ['archived_at']
        );
    }

    public function unarchive(int $conversationId, int $adminUserId): void
    {
        $this->assertOwnsConversation($conversationId, $adminUserId);

        $this->resource->getConnection()->update(
            $this->resource->getTableName('mago_conversation_state'),
            ['archived_at' => null],
            ['conversation_id = ?' => $conversationId]
        );
        $this->dropEmptyState($conversationId);
    }

    public function getList(int $adminUserId, ?int $projectId, bool $archived = false): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(
                ['c' => $this->resource->getTableName('mago_conversation')],
                ['entity_id', 'title', 'updated_at']
            )
            ->joinLeft(
                ['s' => $this->resource->getTableName('mago_conversation_state')],
                's.conversation_id = c.entity_id',
                ['project_id']
            )
            ->joinLeft(['p' => $this->resource->getTableName('mago_project')], 'p.entity_id = s.project_id', [])
            ->where('c.admin_user_id = ?', $adminUserId)
            ->where(
                $archived
                    ? '(s.archived_at IS NOT NULL OR p.archived_at IS NOT NULL)'
                    : '(s.archived_at IS NULL AND p.archived_at IS NULL)'
            )
            ->order('c.updated_at DESC')
            ->order('c.entity_id DESC');

        if ($projectId === null) {
            $select->where('s.project_id IS NULL');
        } else {
            $select->where('s.project_id = ?', $projectId)->where('p.owner_admin_user_id = ?', $adminUserId);
        }

        return array_map(
            static fn (array $row): array => [
                'entity_id' => (int)$row['entity_id'],
                'title' => (string)$row['title'],
                'updated_at' => (string)$row['updated_at'],
                'project_id' => $row['project_id'] === null ? null : (int)$row['project_id'],
            ],
            $connection->fetchAll($select)
        );
    }

    /**
     * @throws NoSuchEntityException
     */
    private function assertOwnsConversation(int $conversationId, int $adminUserId): void
    {
        $connection = $this->resource->getConnection();
        $found = $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName('mago_conversation'), ['entity_id'])
                ->where('entity_id = ?', $conversationId)
                ->where('admin_user_id = ?', $adminUserId)
        );
        if ($found === false || $found === null) {
            throw new NoSuchEntityException(__('This chat does not exist.'));
        }
    }

    /**
     * A chat that is in no project and not archived is the same as a chat with no row.
     */
    private function dropEmptyState(int $conversationId): void
    {
        $this->resource->getConnection()->delete(
            $this->resource->getTableName('mago_conversation_state'),
            ['conversation_id = ?' => $conversationId, 'project_id IS NULL', 'archived_at IS NULL']
        );
    }
}
