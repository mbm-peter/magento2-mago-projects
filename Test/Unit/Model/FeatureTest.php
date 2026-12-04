<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Model;

use MadeByMouses\MagoProjects\Model\Feature;
use Magento\Framework\App\Config\ScopeConfigInterface;
use MagoAssistant\Mago\Api\Config\RepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class FeatureTest extends TestCase
{
    /**
     * @return array<string, array{bool, bool, bool}>
     */
    public static function flags(): array
    {
        return [
            'both on' => [true, true, true],
            'mago off' => [false, true, false],
            'projects off' => [true, false, false],
            'both off' => [false, false, false],
        ];
    }

    #[Test]
    #[DataProvider('flags')]
    public function itNeedsMagoAndTheProjectsSetting(bool $magoOn, bool $projectsOn, bool $expected): void
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')
            ->willReturnCallback(static fn (string $path): bool => $path === 'mago/projects/enabled' && $projectsOn);
        $magoConfig = $this->createStub(RepositoryInterface::class);
        $magoConfig->method('isEnabled')->willReturn($magoOn);

        self::assertSame($expected, (new Feature($scopeConfig, $magoConfig))->isEnabled());
    }

    #[Test]
    public function itIsOffByDefault(): void
    {
        $config = new \SimpleXMLElement((string)file_get_contents(dirname(__DIR__, 3) . '/etc/config.xml'));

        self::assertSame('0', (string)$config->default->mago->projects->enabled);
    }
}
