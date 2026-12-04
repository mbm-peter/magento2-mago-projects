<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use MagoAssistant\Mago\Api\Config\RepositoryInterface as MagoConfig;

/**
 * Whether projects are switched on. The one place that answers it: Mago itself must be enabled
 * and so must the "Enable Projects" setting.
 *
 * Things that hide or freeze chats do not ask this on purpose. Once something is archived it stays
 * hidden and read-only if the setting is switched off again.
 */
class Feature
{
    public const XML_PATH_ENABLED = 'mago/projects/enabled';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly MagoConfig $magoConfig
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->magoConfig->isEnabled() && $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }
}
