<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Controller\Adminhtml\Projects;

use MadeByMouses\MagoProjects\Api\ConversationAssignmentInterface;
use MadeByMouses\MagoProjects\Api\ProjectRepositoryInterface;
use MadeByMouses\MagoProjects\Model\Project\Presenter;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Psr\Log\LoggerInterface;

/**
 * Everything the rail draws, in one answer: the projects with their chats, the chats in no project,
 * and the archive. One request instead of three plus one per project, because every admin request
 * takes the session lock and a request that finds it taken sleeps half a second before it retries.
 */
class Rail extends AbstractProjectsAction implements HttpGetActionInterface
{
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        LoggerInterface $logger,
        private readonly ConversationAssignmentInterface $assignment,
        private readonly ProjectRepositoryInterface $projects,
        private readonly Presenter $presenter
    ) {
        parent::__construct($context, $jsonFactory, $logger);
    }

    protected function releasesSessionLock(): bool
    {
        return true;
    }

    /**
     * @return array{
     *     groups: array<int, array{project: array<string, mixed>|null, chats: array<int, array<string, mixed>>}>,
     *     archived: array{projects: array<int, array<string, mixed>>, chats: array<int, array<string, mixed>>}
     * }
     */
    protected function handle(int $adminUserId): array
    {
        $groups = [];
        foreach ($this->projects->getListByOwner($adminUserId, false) as $row) {
            $project = $this->presenter->project($row);
            $groups[] = [
                'project' => $project,
                'chats' => $this->chats($adminUserId, $project['id'], false),
            ];
        }
        // The chats that are in no project come last, as the rail shows them
        $groups[] = ['project' => null, 'chats' => $this->chats($adminUserId, null, false)];

        return [
            'groups' => $groups,
            'archived' => [
                'projects' => array_map(
                    [$this->presenter, 'project'],
                    $this->projects->getListByOwner($adminUserId, true)
                ),
                'chats' => $this->chats($adminUserId, null, true),
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function chats(int $adminUserId, ?int $projectId, bool $archived): array
    {
        return array_map(
            [$this->presenter, 'chat'],
            $this->assignment->getList($adminUserId, $projectId, $archived)
        );
    }
}
