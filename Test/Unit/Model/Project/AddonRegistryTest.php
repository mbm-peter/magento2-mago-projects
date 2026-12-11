<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Model\Project;

use MadeByMouses\MagoProjects\Model\Project\AddonRegistry;
use MadeByMouses\MagoProjects\Model\Project\Presenter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AddonRegistryTest extends TestCase
{
    #[Test]
    public function onlyRegisteredCodesAreKeptOnceEachInRegistryOrder(): void
    {
        $registry = new AddonRegistry(['b2b' => 'B2B onboarding', 'seo' => 'SEO']);

        self::assertSame(['b2b', 'seo'], $registry->filter(['seo', 'made_up', 'b2b', 'seo']));
    }

    #[Test]
    public function aRequestCannotSwitchOnWhatNobodyRegistered(): void
    {
        self::assertSame([], (new AddonRegistry())->filter(['b2b']));
    }

    #[Test]
    public function itListsTheAddonsByLabel(): void
    {
        $registry = new AddonRegistry(['seo' => 'SEO', 'b2b' => 'B2B onboarding']);

        self::assertSame(['b2b', 'seo'], array_column($registry->all(), 'code'));
    }

    #[Test]
    public function aProjectShowsItsAddonsAndNoneWhenTheColumnIsEmptyOrBroken(): void
    {
        $row = ['entity_id' => 1, 'name' => 'A'];

        self::assertSame(['b2b'], (new Presenter())->project($row + ['addons' => '["b2b"]'])['addons']);
        self::assertSame([], (new Presenter())->project($row + ['addons' => null])['addons']);
        self::assertSame([], (new Presenter())->project($row + ['addons' => '{oops'])['addons']);
    }
}
