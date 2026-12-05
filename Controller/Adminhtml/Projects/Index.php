<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Controller\Adminhtml\Projects;

use MadeByMouses\MagoProjects\Api\ProjectRepositoryInterface;
use MadeByMouses\MagoProjects\Model\Project\Presenter;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Psr\Log\LoggerInterface;

/**
 * The administrator's projects with their chat counts. archived=1 lists the archived ones.
 */
class Index extends AbstractProjectsAction implements HttpGetActionInterface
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

    protected function releasesSessionLock(): bool
    {
        return true;
    }

    protected function handle(int $adminUserId): array
    {
        $rows = $this->projects->getListByOwner($adminUserId, $this->flagParam('archived'));

        return ['projects' => array_map([$this->presenter, 'project'], $rows)];
    }
}
