<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Project;

use MadeByMouses\MagoProjects\Api\ProjectRepositoryInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use MagoAssistant\Mago\Api\ConversationRepositoryInterface;

class ProjectRepository implements ProjectRepositoryInterface
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ConversationRepositoryInterface $conversations,
        private readonly Validator $validator,
        private readonly AddonRegistry $addons
    ) {
    }

    public function create(
        int $ownerAdminUserId,
        string $name,
        ?string $instructions = null,
        array $addons = [],
        ?array $welcome = null
    ): int {
        $connection = $this->resource->getConnection();
        $connection->insert($this->resource->getTableName('mago_project'), [
            'owner_admin_user_id' => $ownerAdminUserId,
            'name' => $this->validator->name($name),
            'instructions' => $this->validator->instructions($instructions),
            'addons' => $this->encodeAddons($addons),
            'welcome' => $this->encodeWelcome($welcome ?? []),
        ]);

        return (int)$connection->lastInsertId($this->resource->getTableName('mago_project'));
    }

    public function getByIdForOwner(int $projectId, int $ownerAdminUserId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('mago_project'))
            ->where('entity_id = ?', $projectId)
            ->where('owner_admin_user_id = ?', $ownerAdminUserId);

        $row = $connection->fetchRow($select);
        if (!is_array($row) || $row === []) {
            throw new NoSuchEntityException(__('This project does not exist.'));
        }

        return $row;
    }

    public function getListByOwner(int $ownerAdminUserId, bool $archived = false): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['p' => $this->resource->getTableName('mago_project')])
            ->joinLeft(
                ['s' => $this->resource->getTableName('mago_conversation_state')],
                's.project_id = p.entity_id AND s.archived_at IS NULL',
                ['chat_count' => new Expression('COUNT(s.conversation_id)')]
            )
            ->where('p.owner_admin_user_id = ?', $ownerAdminUserId)
            ->where($archived ? 'p.archived_at IS NOT NULL' : 'p.archived_at IS NULL')
            ->group('p.entity_id')
            ->order('p.updated_at DESC')
            ->order('p.entity_id DESC');

        return array_map(
            static fn (array $row): array => ['chat_count' => (int)$row['chat_count']] + $row,
            $connection->fetchAll($select)
        );
    }

    public function update(
        int $projectId,
        int $ownerAdminUserId,
        string $name,
        ?string $instructions,
        ?array $addons = null,
        ?array $welcome = null
    ): void {
        $this->getByIdForOwner($projectId, $ownerAdminUserId);

        $data = [
            'name' => $this->validator->name($name),
            'instructions' => $this->validator->instructions($instructions),
        ];
        if ($addons !== null) {
            $data['addons'] = $this->encodeAddons($addons);
        }
        if ($welcome !== null) {
            $data['welcome'] = $this->encodeWelcome($welcome);
        }

        $this->resource->getConnection()->update(
            $this->resource->getTableName('mago_project'),
            $data,
            ['entity_id = ?' => $projectId, 'owner_admin_user_id = ?' => $ownerAdminUserId]
        );
    }

    public function archive(int $projectId, int $ownerAdminUserId): void
    {
        $this->setArchived($projectId, $ownerAdminUserId, new Expression('CURRENT_TIMESTAMP'));
    }

    public function unarchive(int $projectId, int $ownerAdminUserId): void
    {
        $this->setArchived($projectId, $ownerAdminUserId, null);
    }

    public function delete(int $projectId, int $ownerAdminUserId): int
    {
        $project = $this->getByIdForOwner($projectId, $ownerAdminUserId);
        if ($project['archived_at'] === null) {
            throw new LocalizedException(__('Archive the project before you delete it.'));
        }

        $connection = $this->resource->getConnection();
        $connection->beginTransaction();
        try {
            $chatIds = $connection->fetchCol(
                $connection->select()
                    ->from(['s' => $this->resource->getTableName('mago_conversation_state')], ['conversation_id'])
                    ->where('s.project_id = ?', $projectId)
            );
            foreach ($chatIds as $chatId) {
                // Mago's own delete: it scrubs the prompts stored for the chat, then removes it, and
                // the state row goes with it. Scoped to the owner, so a chat that is not theirs stays
                // and the project row below cannot be removed.
                $this->conversations->delete((int)$chatId, $ownerAdminUserId);
            }
            $connection->delete(
                $this->resource->getTableName('mago_project'),
                ['entity_id = ?' => $projectId, 'owner_admin_user_id = ?' => $ownerAdminUserId]
            );
            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }

        return count($chatIds);
    }

    /**
     * @param list<string> $addons
     */
    private function encodeAddons(array $addons): ?string
    {
        $codes = $this->addons->filter($addons);

        return $codes === [] ? null : (string)json_encode($codes);
    }

    /**
     * @param array{title?: mixed, text?: mixed, starters?: mixed} $welcome
     * @throws LocalizedException
     */
    private function encodeWelcome(array $welcome): ?string
    {
        $valid = $this->validator->welcome($welcome);

        return $valid === null ? null : (string)json_encode($valid, JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param Expression|null $archivedAt
     */
    private function setArchived(int $projectId, int $ownerAdminUserId, ?Expression $archivedAt): void
    {
        $this->getByIdForOwner($projectId, $ownerAdminUserId);

        $this->resource->getConnection()->update(
            $this->resource->getTableName('mago_project'),
            ['archived_at' => $archivedAt],
            ['entity_id = ?' => $projectId, 'owner_admin_user_id = ?' => $ownerAdminUserId]
        );
    }
}
