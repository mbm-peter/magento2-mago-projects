<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Project;

use MagoAssistant\Mago\Api\Ai\PromptRequestContextInterface;

/**
 * The project the prompt is being built for. The one place that answers it, so every prompt contributor
 * (this package's and an add-on's) agrees on which project a turn belongs to.
 *
 * Only a project the administrator owns counts, so an id from the browser or from a stored row never
 * reaches a prompt by itself.
 */
class CurrentProject
{
    /** The key the workspace sends its data under (createChat's requestContext) */
    public const CONTEXT_KEY = 'projects';

    public function __construct(
        private readonly StateReader $state,
        private readonly PromptRequestContextInterface $requestContext
    ) {
    }

    /**
     * @return array{id: int, name: string, instructions: string, addons: list<string>}|null null for a chat in no project
     */
    public function of(?int $conversationId, int $adminUserId): ?array
    {
        $project = $conversationId === null
            ? $this->ofNewChat($adminUserId)
            : $this->state->projectOf($conversationId, $adminUserId);
        // The first message of a chat: no project is stored yet, the workspace says where it was started
        if ($project === null && $conversationId !== null && $this->state->isFirstTurn($conversationId)) {
            $project = $this->ofNewChat($adminUserId);
        }

        return $project;
    }

    /**
     * The first message of a chat has no stored project yet, so the workspace says which project it is
     * started in, under the "projects" key of the request context. Only the first turn reads it: a later
     * request can never move a chat, because its own record decides from then on.
     *
     * @return array{id: int, name: string, instructions: string, addons: list<string>}|null
     */
    private function ofNewChat(int $adminUserId): ?array
    {
        $projectId = $this->requestContext->get(self::CONTEXT_KEY)['project_id'] ?? null;
        if (!is_int($projectId) || $projectId <= 0) {
            return null;
        }

        return $this->state->activeProjectOf($projectId, $adminUserId);
    }
}
