<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Controller\Adminhtml\Projects;

use MadeByMouses\MagoProjects\Api\ProjectRepositoryInterface;
use MadeByMouses\MagoProjects\Model\Project\Presenter;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Psr\Log\LoggerInterface;

/**
 * Creates a project, or changes the name and instructions of one when project_id is given.
 */
class Save extends AbstractProjectsAction implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        LoggerInterface $logger,
        private readonly ProjectRepositoryInterface $projects,
        private readonly Presenter $presenter
    ) {
        parent::__construct($context, $jsonFactory, $logger);
    }

    protected function handle(int $adminUserId): array
    {
        $name = $this->stringParam('name');
        $instructions = $this->stringParam('instructions');

        // Codes joined by commas. Without the parameter an edit leaves the add-ons alone; an empty one switches them all off
        $addons = $this->getRequest()->getParam('addons');
        $addons = is_string($addons) ? array_values(array_filter(explode(',', $addons), 'strlen')) : null;

        $projectId = $this->intParam('project_id');
        if ($projectId > 0) {
            $this->projects->update($projectId, $adminUserId, $name, $instructions, $addons);
        } else {
            $projectId = $this->projects->create($adminUserId, $name, $instructions, $addons ?? []);
        }

        return ['project' => $this->presenter->project($this->projects->getByIdForOwner($projectId, $adminUserId))];
    }
}
