<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Project;

use Magento\Framework\App\ResourceConnection;

/**
 * Reads what the package knows about conversations: whether one is archived, and the instructions
 * of its project. Reads only; the repositories write.
 *
 * A conversation is archived when its own archived_at is set or its project's is. Archiving a project
 * writes nothing to its chats, so restoring the project brings back exactly what was visible before.
 */
class StateReader
{
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * Of the given conversation ids, the ones that are archived, on their own or through their project.
     *
     * @param int[] $conversationIds
     * @return int[]
     */
    public function archivedAmong(array $conversationIds): array
    {
        $conversationIds = array_values(array_unique(array_map('intval', $conversationIds)));
        if ($conversationIds === []) {
            return [];
        }

        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['s' => $this->resource->getTableName('mago_conversation_state')], ['conversation_id'])
            ->joinLeft(
                ['p' => $this->resource->getTableName('mago_project')],
                'p.entity_id = s.project_id',
                []
            )
            ->where('s.conversation_id IN (?)', $conversationIds)
            ->where('s.archived_at IS NOT NULL OR p.archived_at IS NOT NULL');

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Of the given conversation ids, the ones that belong to a project.
     *
     * @param int[] $conversationIds
     * @return int[]
     */
    public function inProjectAmong(array $conversationIds): array
    {
        $conversationIds = array_values(array_unique(array_map('intval', $conversationIds)));
        if ($conversationIds === []) {
            return [];
        }

        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('mago_conversation_state'), ['conversation_id'])
            ->where('conversation_id IN (?)', $conversationIds)
            ->where('project_id IS NOT NULL');

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Whether this is the first turn of the conversation: no project is stored for it and it holds at most
     * one message, the one being answered. The chat controller stores the conversation and that message
     * before it builds the prompt, so this is what a brand-new chat looks like at that point.
     */
    public function isFirstTurn(int $conversationId): bool
    {
        $connection = $this->resource->getConnection();
        $stored = $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName('mago_conversation_state'), ['conversation_id'])
                ->where('conversation_id = ?', $conversationId)
        );
        if ($stored !== false) {
            return false;
        }

        $messages = (int)$connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName('mago_message'), ['COUNT(*)'])
                ->where('conversation_id = ?', $conversationId)
        );

        return $messages <= 1;
    }

    /**
     * A project by id, for a chat that is not stored yet. Only one the administrator owns that is not in
     * the archive counts: the id came from the browser, so it proves nothing by itself.
     *
     * @return array{id: int, name: string, instructions: string, addons: list<string>}|null
     */
    public function activeProjectOf(int $projectId, int $adminUserId): ?array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('mago_project'), ['entity_id', 'name', 'instructions', 'addons'])
            ->where('entity_id = ?', $projectId)
            ->where('owner_admin_user_id = ?', $adminUserId)
            ->where('archived_at IS NULL');

        $row = $connection->fetchRow($select);

        return is_array($row) ? $this->shape($row) : null;
    }

    /**
     * The project a conversation belongs to: its name and instructions (the instructions may be an
     * empty string), or null when the chat is in no project. Only a project the administrator owns
     * counts, so a stored project id alone never reaches the prompt.
     *
     * @return array{id: int, name: string, instructions: string, addons: list<string>}|null
     */
    public function projectOf(int $conversationId, int $adminUserId): ?array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['s' => $this->resource->getTableName('mago_conversation_state')], [])
            ->join(
                ['p' => $this->resource->getTableName('mago_project')],
                'p.entity_id = s.project_id',
                ['entity_id', 'name', 'instructions', 'addons']
            )
            ->where('s.conversation_id = ?', $conversationId)
            ->where('p.owner_admin_user_id = ?', $adminUserId);

        $row = $connection->fetchRow($select);

        return is_array($row) ? $this->shape($row) : null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{id: int, name: string, instructions: string, addons: list<string>}
     */
    private function shape(array $row): array
    {
        $addons = json_decode((string)($row['addons'] ?? ''), true);

        return [
            'id' => (int)$row['entity_id'],
            'name' => (string)$row['name'],
            'instructions' => (string)($row['instructions'] ?? ''),
            'addons' => is_array($addons) ? array_values(array_filter($addons, 'is_string')) : [],
        ];
    }
}
