<?php

declare(strict_types=1);

namespace Http\Actions\User;

use App\Application\Handlers\User\DeleteUserHandler;
use App\Application\Security\CurrentUser;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\User\SoftDeleteUserAction;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class SoftDeleteUserActionTest extends TestCase {
    public function testReturnsVoid() : void {
        $logger = $this->createMock(LoggerInterface::class);
        $handler = $this->createMock(DeleteUserHandler::class);

        $handler
            ->expects($this->once())
            ->method('softDelete')
            ->with(new UserId('550e8400-e29b-41d4-a716-446655440000'));

        $action = new SoftDeleteUserAction($logger, $handler);

        $currentUser = new CurrentUser(
            new UserId('660e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::USER_DELETE->value],
            10,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute(
                'id',
                '550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(204, $result->getStatusCode());
    }

    public function testThrowsForbiddenWithoutDeletePermission() : void {
        $logger = $this->createMock(LoggerInterface::class);
        $handler = $this->createMock(DeleteUserHandler::class);

        $handler
            ->expects($this->never())
            ->method('softDelete');

        $action = new SoftDeleteUserAction($logger, $handler);

        $currentUser = new CurrentUser(
            new UserId('660e8400-e29b-41d4-a716-446655440000'),
            [],
            [],
            10,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute(
                'id',
                '550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }

    public function testThrowsForbiddenWhenDeletingSelf() : void {
        $logger = $this->createMock(LoggerInterface::class);
        $handler = $this->createMock(DeleteUserHandler::class);

        $handler
            ->expects($this->never())
            ->method('softDelete');

        $action = new SoftDeleteUserAction($logger, $handler);

        $userId = '550e8400-e29b-41d4-a716-446655440000';

        $currentUser = new CurrentUser(
            new UserId($userId),
            [],
            [Permission::USER_DELETE->value],
            10,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                "/users/$userId",
            )
            ->withAttribute('id', $userId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }
}
