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
 * The chats of one project, or of no project when project_id is left out. archived=1 lists the
 * archived ones.
 */
class Conversations extends AbstractProjectsAction implements HttpGetActionInterface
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

    protected function handle(int $adminUserId): array
    {
        $projectId = $this->intParam('project_id') ?: null;
        if ($projectId !== null) {
            // A project that is missing or not theirs is an error, not an empty list
            $this->projects->getByIdForOwner($projectId, $adminUserId);
        }

        $rows = $this->assignment->getList($adminUserId, $projectId, $this->flagParam('archived'));

        return ['conversations' => array_map([$this->presenter, 'chat'], $rows)];
    }
}
