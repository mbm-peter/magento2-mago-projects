<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Controller\Adminhtml\Projects;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * What every projects endpoint shares: the administrator it acts for, the JSON answer, and the errors.
 * An endpoint only says what to do, in handle().
 *
 * Answers are JSON: the data on success, {"error": "..."} on a failure. ACL and form key checks run in
 * dispatch(), before execute(); the setting that turns projects on is a plugin on this class
 * (Plugin\Controller\Adminhtml\RequireProjectsEnabled).
 */
abstract class AbstractProjectsAction extends Action
{
    public const ADMIN_RESOURCE = 'MadeByMouses_MagoProjects::projects';

    public function __construct(
        Context $context,
        private readonly JsonFactory $jsonFactory,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    /**
     * @param int $adminUserId the administrator the request is made by, never taken from the request
     * @return array<string, mixed> the JSON answer
     * @throws LocalizedException for a failure the administrator can read and act on
     */
    abstract protected function handle(int $adminUserId): array;

    /**
     * Whether the endpoint gives up the session lock once the administrator is known. The session is
     * locked for the whole request, so requests sent together queue behind each other, half a second
     * apart. Only an endpoint that reads and writes nothing in the session may say yes.
     */
    protected function releasesSessionLock(): bool
    {
        return false;
    }

    public function execute(): ResultInterface
    {
        $result = $this->jsonFactory->create();

        $user = $this->_auth->getUser();
        $adminUserId = $user ? (int)$user->getId() : 0;
        if ($adminUserId === 0) {
            return $result->setData(['error' => (string)__('You are not signed in.')]);
        }

        // Who the admin is has been read; a read-only endpoint does not need the session after this
        if ($this->releasesSessionLock()) {
            $this->_session->writeClose();
        }

        try {
            return $result->setData($this->handle($adminUserId));
        } catch (LocalizedException $e) {
            // Also covers NoSuchEntityException: a project or chat that is missing or not theirs
            return $result->setData(['error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            $this->logger->error('Mago Projects: ' . static::class . ': ' . $e->getMessage(), ['exception' => $e]);

            return $result->setData(['error' => (string)__('Something went wrong. Try again.')]);
        }
    }

    protected function intParam(string $name): int
    {
        return (int)$this->getRequest()->getParam($name, 0);
    }

    protected function stringParam(string $name): string
    {
        $value = $this->getRequest()->getParam($name, '');

        return is_string($value) ? $value : '';
    }

    /**
     * A flag in the request: 1 or true is on, 0, false or empty is off, and a missing one is $default.
     */
    protected function flagParam(string $name, bool $default = false): bool
    {
        $value = $this->getRequest()->getParam($name);
        if ($value === null) {
            return $default;
        }

        return in_array($value, [1, '1', true, 'true'], true);
    }

    /**
     * @param string $name
     * @throws LocalizedException when the id is missing
     */
    protected function requiredId(string $name): int
    {
        $id = $this->intParam($name);
        if ($id <= 0) {
            throw new LocalizedException(__('The request is missing "%1".', $name));
        }

        return $id;
    }
}
