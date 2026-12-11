<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Block\Adminhtml\Workspace;

use Magento\Backend\Block\Template;

/**
 * The workspace's right sidebar: one tab per child block. A module adds a tab by putting a block in
 * the `mago.workspace.sidebar` block from layout XML, with these arguments:
 *
 *   tab_label   the text on the tab (translated here)
 *   sort_order  lower comes first (optional, default 100)
 *   tab_active  true to open on this tab (optional; the first tab opens otherwise)
 *   tab_addon   the code of a project add-on (optional): the tab only shows in a project that has it on.
 *               Without it the tab shows everywhere. Register the code with Model\Project\AddonRegistry.
 *
 * The sidebar only renders children that have a tab_label, so a child block can still be used for markup.
 */
class Sidebar extends Template
{
    /**
     * @return list<array{id: string, label: string, html: string, active: bool, addon: string}>
     */
    public function getTabs(): array
    {
        $tabs = [];
        foreach ($this->getChildNames() as $position => $name) {
            $block = $this->getLayout()->getBlock($name);
            if (!$block || !$block->getData('tab_label')) {
                continue;
            }
            $tabs[] = [
                'order' => (int)($block->getData('sort_order') ?? 100),
                'position' => $position,
                'id' => preg_replace('/[^a-z0-9_-]+/i', '-', $name),
                'label' => (string)__($block->getData('tab_label')),
                'html' => $block->toHtml(),
                'active' => (bool)$block->getData('tab_active'),
                'addon' => (string)$block->getData('tab_addon'),
            ];
        }
        usort($tabs, static fn (array $a, array $b): int => [$a['order'], $a['position']] <=> [$b['order'], $b['position']]);

        $hasActive = in_array(true, array_column($tabs, 'active'), true);
        foreach ($tabs as $i => &$tab) {
            $tab['active'] = $hasActive ? $tab['active'] : $i === 0;
            unset($tab['order'], $tab['position']);
        }

        return $tabs;
    }
}
