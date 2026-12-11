<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Controller\Adminhtml\Projects;

use MadeByMouses\MagoProjects\Controller\Adminhtml\Projects\AbstractProjectsAction;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * What every projects endpoint promises before it runs: the method it answers, the ACL resource it
 * asks for, and the gate that switches it off.
 */
final class EndpointContractTest extends TestCase
{
    private const MODULE_DIR = __DIR__ . '/../../../../..';

    /** What changes or deletes data, or calls the AI provider, only answers POST, so Magento checks the form key on it. */
    private const POST = ['Save', 'Archive', 'Delete', 'AssignChat', 'ArchiveChat', 'RenameChat', 'GenerateWelcome'];

    private const GET = ['Index', 'Conversations', 'Rail'];

    /**
     * @return array<string, array{string}>
     */
    public static function endpoints(): array
    {
        $all = [];
        foreach (array_merge(self::POST, self::GET) as $name) {
            $all[$name] = [$name];
        }

        return $all;
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function itOnlyAnswersTheMethodItNeeds(string $name): void
    {
        $interfaces = class_implements($this->class($name));
        $expected = in_array($name, self::POST, true) ? HttpPostActionInterface::class : HttpGetActionInterface::class;
        $other = $expected === HttpPostActionInterface::class ? HttpGetActionInterface::class : HttpPostActionInterface::class;

        self::assertContains($expected, $interfaces);
        self::assertNotContains($other, $interfaces);
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function itSitsBehindTheProjectsGate(string $name): void
    {
        self::assertTrue(is_subclass_of($this->class($name), AbstractProjectsAction::class));
    }

    #[Test]
    public function everyEndpointOnTheDiskIsCoveredHere(): void
    {
        $onDisk = array_map(
            static fn (string $file): string => basename($file, '.php'),
            glob(self::MODULE_DIR . '/Controller/Adminhtml/Projects/*.php') ?: []
        );
        $onDisk = array_values(array_diff($onDisk, ['AbstractProjectsAction']));
        sort($onDisk);
        $known = array_merge(self::POST, self::GET);
        sort($known);

        self::assertSame($known, $onDisk, 'a new endpoint needs a line in POST or GET above');
    }

    #[Test]
    public function theResourceTheyAskForIsDeclaredInAclXml(): void
    {
        $acl = (string)file_get_contents(self::MODULE_DIR . '/etc/acl.xml');

        self::assertStringContainsString('id="' . AbstractProjectsAction::ADMIN_RESOURCE . '"', $acl);
    }

    #[Test]
    public function noEndpointOverridesTheResource(): void
    {
        foreach (glob(self::MODULE_DIR . '/Controller/Adminhtml/Projects/*.php') ?: [] as $file) {
            if (basename($file) === 'AbstractProjectsAction.php') {
                continue;
            }
            self::assertStringNotContainsString('ADMIN_RESOURCE', (string)file_get_contents($file), basename($file));
        }
    }

    #[Test]
    public function theGatePluginIsRegisteredOnTheAbstractAction(): void
    {
        $di = (string)file_get_contents(self::MODULE_DIR . '/etc/adminhtml/di.xml');

        self::assertStringContainsString('AbstractProjectsAction', $di);
        self::assertStringContainsString('RequireProjectsEnabled', $di);
    }

    private function class(string $name): string
    {
        return 'MadeByMouses\\MagoProjects\\Controller\\Adminhtml\\Projects\\' . $name;
    }
}
