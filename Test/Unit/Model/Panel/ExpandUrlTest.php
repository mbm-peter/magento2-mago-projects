<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Model\Panel;

use MadeByMouses\MagoProjects\Model\Feature;
use MadeByMouses\MagoProjects\Model\Panel\ExpandUrl;
use Magento\Backend\Model\UrlInterface;
use Magento\Framework\AuthorizationInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ExpandUrlTest extends TestCase
{
    private function provider(bool $enabled, bool $allowed): ExpandUrl
    {
        $feature = $this->createStub(Feature::class);
        $feature->method('isEnabled')->willReturn($enabled);
        $authorization = $this->createStub(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            static fn (string $resource): bool => $allowed && $resource === 'MadeByMouses_MagoProjects::projects'
        );
        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            static fn (string $route): string => 'https://admin.test/' . $route . '/key/abc/'
        );

        return new ExpandUrl($feature, $authorization, $url);
    }

    #[Test]
    public function theWorkspaceUrlIsPublishedWhenProjectsAreOnAndAllowed(): void
    {
        self::assertSame(
            ['expandUrl' => 'https://admin.test/mago_projects/workspace/index/key/abc/'],
            $this->provider(true, true)->getConfig()
        );
    }

    #[Test]
    public function nothingIsPublishedWithProjectsOff(): void
    {
        self::assertSame([], $this->provider(false, true)->getConfig());
    }

    #[Test]
    public function nothingIsPublishedWithoutTheAclResource(): void
    {
        self::assertSame([], $this->provider(true, false)->getConfig());
    }
}
