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
 * Archives a project, or restores it with archived=0.
 */
class Archive extends AbstractProjectsAction implements HttpPostActionInterface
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
        $projectId = $this->requiredId('project_id');

        if ($this->flagParam('archived', true)) {
            $this->projects->archive($projectId, $adminUserId);
        } else {
            $this->projects->unarchive($projectId, $adminUserId);
        }

        return ['success' => true];
    }
}
