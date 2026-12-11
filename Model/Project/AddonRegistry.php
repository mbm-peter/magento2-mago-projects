<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Model\Project;

/**
 * The add-ons a project can switch on. A module registers one in di.xml (code => label) and gives its
 * sidebar tab the same code as `tab_addon`; the tab then only shows in the projects that have it on.
 *
 * This decides what an administrator sees, not what they may do: ACL still guards every endpoint and tool.
 */
class AddonRegistry
{
    /**
     * @param array<string, string> $addons code => label
     */
    public function __construct(private readonly array $addons = [])
    {
    }

    /**
     * @return list<array{code: string, label: string}>
     */
    public function all(): array
    {
        $list = [];
        foreach ($this->addons as $code => $label) {
            $list[] = ['code' => (string)$code, 'label' => (string)__($label)];
        }
        usort($list, static fn (array $a, array $b): int => strcasecmp($a['label'], $b['label']));

        return $list;
    }

    /**
     * Keeps the codes that are registered, once each, in a fixed order. What is stored never holds a
     * code that a request made up.
     *
     * @param array<mixed> $codes
     * @return list<string>
     */
    public function filter(array $codes): array
    {
        $known = array_keys($this->addons);

        return array_values(array_filter(
            array_map('strval', $known),
            static fn (string $code): bool => in_array($code, $codes, true)
        ));
    }
}
