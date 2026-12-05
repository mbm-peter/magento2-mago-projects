<?php
/**
 * Copyright © Made by Mouses
 */
declare(strict_types=1);

namespace MadeByMouses\MagoProjects\Test\Unit\Controller\Adminhtml\Projects;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth;
use Magento\Backend\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json as JsonResult;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\User\Model\User;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * What a test of a projects endpoint needs: a context with a signed-in admin (or none), a request
 * with parameters, and a JSON result that records the answer.
 */
abstract class ProjectsActionTestCase extends TestCase
{
    protected const ADMIN_USER_ID = 7;

    /** @var array<int, array<string, mixed>> */
    protected array $responses = [];

    protected LoggerInterface $logger;

    /** The admin session: a read-only endpoint closes it, which is what the tests count. */
    protected Session $session;

    protected function setUp(): void
    {
        $this->responses = [];
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->session = $this->createMock(Session::class);
    }

    /**
     * @param array<string, mixed> $params
     * @return array{Context, JsonFactory, LoggerInterface}
     */
    protected function arguments(array $params = [], ?int $adminUserId = self::ADMIN_USER_ID): array
    {
        $auth = $this->createStub(Auth::class);
        if ($adminUserId !== null) {
            $user = $this->createStub(User::class);
            $user->method('getId')->willReturn($adminUserId);
            $auth->method('getUser')->willReturn($user);
        }

        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $name, mixed $default = null): mixed => $params[$name] ?? $default
        );

        $context = $this->createStub(Context::class);
        $context->method('getAuth')->willReturn($auth);
        $context->method('getRequest')->willReturn($request);
        $context->method('getSession')->willReturn($this->session);

        $result = $this->createStub(JsonResult::class);
        $result->method('setData')->willReturnCallback(function (array $data) use (&$result) {
            $this->responses[] = $data;
            return $result;
        });
        $jsonFactory = $this->createStub(JsonFactory::class);
        $jsonFactory->method('create')->willReturn($result);

        return [$context, $jsonFactory, $this->logger];
    }
}
