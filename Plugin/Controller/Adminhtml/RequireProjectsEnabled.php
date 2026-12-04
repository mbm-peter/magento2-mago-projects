<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Plugin\Controller\Adminhtml;

use MadeByMouses\MagoProjects\Model\Feature;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Answers the projects endpoints with an error while projects are switched off, in the {"error": ...}
 * shape they answer every failure in. Wraps execute(), so the backend's ACL and form key checks in
 * dispatch() still run first.
 */
class RequireProjectsEnabled
{
    public function __construct(
        private readonly Feature $feature,
        private readonly ResultFactory $resultFactory
    ) {
    }

    public function aroundExecute(ActionInterface $subject, callable $proceed): ResultInterface|ResponseInterface
    {
        if (!$this->feature->isEnabled()) {
            /** @var Json $result */
            $result = $this->resultFactory->create(ResultFactory::TYPE_JSON);

            return $result->setData(['error' => (string)__('Projects are not enabled.')]);
        }

        return $proceed();
    }
}
