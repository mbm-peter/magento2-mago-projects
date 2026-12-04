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
 * Archives one chat, or restores it with archived=0.
 */
class ArchiveChat extends AbstractProjectsAction implements HttpPostActionInterface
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
        $conversationId = $this->requiredId('conversation_id');

        if ($this->flagParam('archived', true)) {
            $this->assignment->archive($conversationId, $adminUserId);
        } else {
            $this->assignment->unarchive($conversationId, $adminUserId);
        }

        return ['success' => true];
    }
}
