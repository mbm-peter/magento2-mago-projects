<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Api;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Projects, always scoped to the administrator who owns them. A project that is missing and one that
 * belongs to someone else look the same: both throw NoSuchEntityException.
 *
 * @api
 */
interface ProjectRepositoryInterface
{
    /**
     * @param int $ownerAdminUserId
     * @param string $name
     * @param string|null $instructions added to the prompt of the project's chats
     * @param list<string> $addons codes of the add-ons switched on for the project; codes nobody registered are dropped
     * @param array{title?: string, text?: string, starters?: list<string>|string}|null $welcome the welcome state of the project's new chats
     * @return int the new project id
     * @throws LocalizedException when the name is empty or too long, or the instructions or the welcome are not valid
     */
    public function create(
        int $ownerAdminUserId,
        string $name,
        ?string $instructions = null,
        array $addons = [],
        ?array $welcome = null
    ): int;

    /**
     * @param int $projectId
     * @param int $ownerAdminUserId
     * @return array<string, mixed> entity_id, owner_admin_user_id, name, instructions, addons (JSON), welcome (JSON), archived_at, created_at, updated_at
     * @throws NoSuchEntityException
     */
    public function getByIdForOwner(int $projectId, int $ownerAdminUserId): array;

    /**
     * Rows as getByIdForOwner(), most recently changed first, each with chat_count (the chats in the
     * project that are not archived on their own).
     *
     * @param int $ownerAdminUserId
     * @param bool $archived true for archived projects, false for the active ones
     * @return array<int, array<string, mixed>>
     */
    public function getListByOwner(int $ownerAdminUserId, bool $archived = false): array;

    /**
     * @param int $projectId
     * @param int $ownerAdminUserId
     * @param string $name
     * @param string|null $instructions
     * @param list<string>|null $addons the add-ons switched on; null leaves them as they are
     * @param array{title?: string, text?: string, starters?: list<string>|string}|null $welcome null leaves the welcome as it is; empty parts remove it
     * @return void
     * @throws NoSuchEntityException
     * @throws LocalizedException when the name, instructions or welcome are not valid
     */
    public function update(
        int $projectId,
        int $ownerAdminUserId,
        string $name,
        ?string $instructions,
        ?array $addons = null,
        ?array $welcome = null
    ): void;

    /**
     * Hides the project and its chats. Nothing is written to the chats, so restoring the project brings
     * back exactly what was visible before.
     *
     * @param int $projectId
     * @param int $ownerAdminUserId
     * @return void
     * @throws NoSuchEntityException
     */
    public function archive(int $projectId, int $ownerAdminUserId): void;

    /**
     * @param int $projectId
     * @param int $ownerAdminUserId
     * @return void
     * @throws NoSuchEntityException
     */
    public function unarchive(int $projectId, int $ownerAdminUserId): void;

    /**
     * Deletes an archived project and every chat in it, for good. Each chat goes through Mago's own
     * delete so the prompts stored for it are scrubbed. All or nothing.
     *
     * @param int $projectId
     * @param int $ownerAdminUserId
     * @return int how many chats were deleted with it
     * @throws NoSuchEntityException
     * @throws LocalizedException when the project is not archived
     */
    public function delete(int $projectId, int $ownerAdminUserId): int;
}
