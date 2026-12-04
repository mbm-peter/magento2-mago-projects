<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Plugin\Controller\Adminhtml;

use MadeByMouses\MagoProjects\Model\Feature;
use MadeByMouses\MagoProjects\Plugin\Controller\Adminhtml\RequireProjectsEnabled;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RequireProjectsEnabledTest extends TestCase
{
    /** @var array<int, array<string, mixed>> */
    private array $responses = [];

    private function plugin(bool $enabled): RequireProjectsEnabled
    {
        $feature = $this->createStub(Feature::class);
        $feature->method('isEnabled')->willReturn($enabled);

        $result = $this->createStub(Json::class);
        $result->method('setData')->willReturnCallback(function (array $data) use (&$result) {
            $this->responses[] = $data;
            return $result;
        });
        $factory = $this->createStub(ResultFactory::class);
        $factory->method('create')->willReturn($result);

        return new RequireProjectsEnabled($feature, $factory);
    }

    #[Test]
    public function withProjectsOffTheEndpointDoesNotRun(): void
    {
        $ran = false;

        $this->plugin(false)->aroundExecute(
            $this->createStub(ActionInterface::class),
            function () use (&$ran): ResultInterface {
                $ran = true;
                return $this->createStub(ResultInterface::class);
            }
        );

        self::assertFalse($ran);
        self::assertSame([['error' => 'Projects are not enabled.']], $this->responses);
    }

    #[Test]
    public function withProjectsOnTheEndpointRunsAndItsAnswerIsReturned(): void
    {
        $answer = $this->createStub(ResultInterface::class);

        $returned = $this->plugin(true)->aroundExecute(
            $this->createStub(ActionInterface::class),
            static fn (): ResultInterface => $answer
        );

        self::assertSame($answer, $returned);
        self::assertSame([], $this->responses);
    }
}
