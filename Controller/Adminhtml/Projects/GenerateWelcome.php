<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Controller\Adminhtml\Projects;

use MadeByMouses\MagoProjects\Model\Welcome\Generator;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Psr\Log\LoggerInterface;

/**
 * A suggestion for one part of a project's welcome (part = title, text or starters), made from the
 * name and instructions as they stand in the form. Nothing is stored: the form takes the suggestion
 * and Save keeps it. POST, because it calls the AI provider on every request.
 */
class GenerateWelcome extends AbstractProjectsAction implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        LoggerInterface $logger,
        private readonly Generator $generator
    ) {
        parent::__construct($context, $jsonFactory, $logger);
    }

    /**
     * The AI call takes seconds, and nothing here uses the session once the admin is known: the other
     * requests of the page must not queue behind it.
     */
    protected function releasesSessionLock(): bool
    {
        return true;
    }

    protected function handle(int $adminUserId): array
    {
        return ['value' => $this->generator->generate(
            $this->stringParam('part'),
            $this->stringParam('name'),
            $this->stringParam('instructions'),
            [
                'title' => $this->stringParam('welcome_title'),
                'text' => $this->stringParam('welcome_text'),
                'starters' => $this->stringParam('welcome_starters'),
            ],
            $adminUserId
        )];
    }
}
