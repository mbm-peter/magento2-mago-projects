<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Api;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Which project a chat is in, and whether it is archived. Always scoped to the administrator who owns
 * the chat; a chat that is missing and one that belongs to someone else both throw NoSuchEntityException.
 *
 * A chat is archived when its own archived_at is set or its project's is.
 *
 * @api
 */
interface ConversationAssignmentInterface
{
    /**
     * Moves a chat into a project, or out of every project with null.
     *
     * @param int $conversationId
     * @param int $adminUserId
     * @param int|null $projectId a project the administrator owns that is not archived
     * @return void
     * @throws NoSuchEntityException when the chat or the project is not theirs
     * @throws LocalizedException when the project is archived
     */
    public function moveToProject(int $conversationId, int $adminUserId, ?int $projectId): void;

    /**
     * @param int $conversationId
     * @param int $adminUserId
     * @return void
     * @throws NoSuchEntityException
     */
    public function archive(int $conversationId, int $adminUserId): void;

    /**
     * @param int $conversationId
     * @param int $adminUserId
     * @return void
     * @throws NoSuchEntityException
     */
    public function unarchive(int $conversationId, int $adminUserId): void;

    /**
     * The administrator's chats, most recently changed first.
     *
     * @param int $adminUserId
     * @param int|null $projectId a project of theirs, or null for the chats that are in no project
     * @param bool $archived true for archived chats, false for the active ones
     * @return array<int, array{entity_id: int, title: string, updated_at: string, project_id: int|null}>
     */
    public function getList(int $adminUserId, ?int $projectId, bool $archived = false): array;
}
