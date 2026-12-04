<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Controller\Adminhtml\Projects;

use MadeByMouses\MagoProjects\Api\ConversationAssignmentInterface;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Psr\Log\LoggerInterface;

/**
 * Moves a chat into a project, or out of every project when project_id is left out or 0.
 */
class AssignChat extends AbstractProjectsAction implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        LoggerInterface $logger,
        private readonly ConversationAssignmentInterface $assignment
    ) {
        parent::__construct($context, $jsonFactory, $logger);
    }

    protected function handle(int $adminUserId): array
    {
        $this->assignment->moveToProject(
            $this->requiredId('conversation_id'),
            $adminUserId,
            $this->intParam('project_id') ?: null
        );

        return ['success' => true];
    }
}
