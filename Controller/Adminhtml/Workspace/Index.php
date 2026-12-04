<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Controller\Adminhtml\Workspace;

use MadeByMouses\MagoProjects\Model\Feature;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\ForwardFactory;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * The projects workspace: a full page with the projects and their chats on the left and the chat in
 * the middle. With projects switched off the page does not exist: the admin gets the usual "page not
 * found" and not an empty shell.
 */
class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MadeByMouses_MagoProjects::projects';

    public function __construct(
        Context $context,
        private readonly Feature $feature,
        private readonly PageFactory $pageFactory,
        private readonly ForwardFactory $forwardFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        if (!$this->feature->isEnabled()) {
            return $this->forwardFactory->create()->forward('noroute');
        }

        $page = $this->pageFactory->create();
        $page->getConfig()->getTitle()->set((string)__('Projects'));

        return $page;
    }
}
