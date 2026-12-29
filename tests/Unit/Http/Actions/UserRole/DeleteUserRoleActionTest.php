<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Actions\UserRole;

use App\Application\Commands\UserRole\UserRoleCommand;
use App\Application\Handlers\UserRole\DeleteUserRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\UserRole\DeleteUserRoleAction;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class DeleteUserRoleActionTest extends TestCase {
    public function testDeletesUserRoleAndReturns204() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440002'),
            [],
            [Permission::USER_ROLE_DELETE->value],
            50,
        );

        $handler = $this->createMock(DeleteUserRoleHandler::class);
        $handler
            ->expects($this->once())
            ->method('handle')
            ->with(
                $this->callback(
                    static function (UserRoleCommand $command) : bool {
                        return
                            $command->userId === '550e8400-e29b-41d4-a716-446655440000'
                            &&
                            $command->roleId === '660e8400-e29b-41d4-a716-446655440001';
                    },
                ),
                $currentUser,
            );

        $action = new DeleteUserRoleAction(
            $logger,
            $handler,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('DELETE', '/users/550e8400-e29b-41d4-a716-446655440000/roles/660e8400-e29b-41d4-a716-446655440001')
            ->withAttribute('id', '550e8400-e29b-41d4-a716-446655440000')
            ->withAttribute('roleId', '660e8400-e29b-41d4-a716-446655440001')
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(204, $result->getStatusCode());
    }

    public function testAllowsDeletingOtherUsersRole() : void {
        $userId = '11111111-1111-1111-1111-111111111111';
        $roleId = '22222222-2222-2222-2222-222222222222';

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::USER_ROLE_DELETE->value],
            50,
        );

        $handler = $this->createMock(DeleteUserRoleHandler::class);
        $handler
            ->expects($this->once())
            ->method('handle')
            ->with(
                $this->callback(
                    static fn (UserRoleCommand $command) : bool => $command->userId === $userId
                        && $command->roleId === $roleId,
                ),
                $currentUser,
            );

        $action = new DeleteUserRoleAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                "/users/$userId/roles/$roleId",
            )
            ->withAttribute('id', $userId)
            ->withAttribute('roleId', $roleId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(204, $result->getStatusCode());
    }

    public function testThrowsForbiddenWithoutDeletePermission() : void {
        $userId = '11111111-1111-1111-1111-111111111111';
        $roleId = '22222222-2222-2222-2222-222222222222';

        $handler = $this->createMock(DeleteUserRoleHandler::class);
        $handler
            ->expects($this->never())
            ->method('handle');

        $action = new DeleteUserRoleAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            [],
            50,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                "/users/$userId/roles/$roleId",
            )
            ->withAttribute('id', $userId)
            ->withAttribute('roleId', $roleId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }

    public function testPassesOwnRoleDeletionToHandler() : void {
        $userId = '11111111-1111-1111-1111-111111111111';
        $roleId = '22222222-2222-2222-2222-222222222222';

        $currentUser = new CurrentUser(
            new UserId($userId),
            [],
            [Permission::USER_ROLE_DELETE->value],
            50,
        );

        $handler = $this->createMock(DeleteUserRoleHandler::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with(
                $this->callback(
                    static fn (UserRoleCommand $command) : bool => $command->userId === $userId
                        && $command->roleId === $roleId,
                ),
                $currentUser,
            );

        $action = new DeleteUserRoleAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                "/users/$userId/roles/$roleId",
            )
            ->withAttribute('id', $userId)
            ->withAttribute('roleId', $roleId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(204, $result->getStatusCode());
    }
}
