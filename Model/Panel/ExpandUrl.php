<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Panel;

use MadeByMouses\MagoProjects\Model\Feature;
use Magento\Backend\Model\UrlInterface;
use Magento\Framework\AuthorizationInterface;
use MagoAssistant\Mago\Api\PanelConfigProviderInterface;

/**
 * Tells the side panel where its expand button goes: the projects workspace, for an administrator who
 * may use it and only while projects are switched on. Without it the button keeps the panel's own full
 * size mode.
 *
 * The panel is built on every admin page, so this does no work beyond the setting and one ACL check.
 */
class ExpandUrl implements PanelConfigProviderInterface
{
    public function __construct(
        private readonly Feature $feature,
        private readonly AuthorizationInterface $authorization,
        private readonly UrlInterface $url
    ) {
    }

    public function getConfig(): array
    {
        if (!$this->feature->isEnabled() || !$this->authorization->isAllowed('MadeByMouses_MagoProjects::projects')) {
            return [];
        }

        return ['expandUrl' => $this->url->getUrl('mago_projects/workspace/index')];
    }
}
