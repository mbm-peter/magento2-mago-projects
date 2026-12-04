<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Controller\Adminhtml\Projects;

use MadeByMouses\MagoProjects\Api\ProjectRepositoryInterface;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Psr\Log\LoggerInterface;

/**
 * Deletes an archived project and every chat in it, for good. The answer says how many chats went with it.
 */
class Delete extends AbstractProjectsAction implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        LoggerInterface $logger,
        private readonly ProjectRepositoryInterface $projects
    ) {
        parent::__construct($context, $jsonFactory, $logger);
    }

    protected function handle(int $adminUserId): array
    {
        $deletedChats = $this->projects->delete($this->requiredId('project_id'), $adminUserId);

        return ['success' => true, 'deleted_chats' => $deletedChats];
    }
}
