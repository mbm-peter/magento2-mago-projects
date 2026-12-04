<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Controller\Adminhtml\Projects;

use MadeByMouses\MagoProjects\Model\Project\Validator;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use MagoAssistant\Mago\Api\ConversationRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Gives one of the administrator's chats a new title. Core stores the title, so this goes through core's
 * repository, which is also where the rule that a chat belongs to one administrator is kept.
 */
class RenameChat extends AbstractProjectsAction implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        LoggerInterface $logger,
        private readonly ConversationRepositoryInterface $conversations,
        private readonly Validator $validator
    ) {
        parent::__construct($context, $jsonFactory, $logger);
    }

    protected function handle(int $adminUserId): array
    {
        $conversationId = $this->requiredId('conversation_id');
        $title = $this->validator->chatTitle($this->stringParam('title'));

        try {
            $this->conversations->getByIdForUser($conversationId, $adminUserId);
        } catch (\InvalidArgumentException) {
            throw new NoSuchEntityException(__('This chat does not exist.'));
        }
        $this->conversations->updateTitle($conversationId, $title);

        return ['success' => true, 'title' => $title];
    }
}
