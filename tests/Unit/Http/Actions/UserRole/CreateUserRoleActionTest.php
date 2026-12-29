<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Actions\UserRole;

use App\Application\Commands\UserRole\UserRoleCommand;
use App\Application\Handlers\UserRole\SaveUserRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\UserRole\CreateUserRoleAction;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class CreateUserRoleActionTest extends TestCase {
    public function testCreatesUserRoleAndReturns204WhenRequestBodyIsValid() : void {
        $logger = $this->createMock(LoggerInterface::class);
        $handler = $this->createMock(SaveUserRoleHandler::class);

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440002'),
            [],
            [Permission::USER_ROLE_CREATE->value],
            50,
        );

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

        $action = new CreateUserRoleAction(
            $logger,
            $handler,
        );

        $requestBody = [
            'roleId' => '660e8400-e29b-41d4-a716-446655440001',
        ];

        $request = new ServerRequestFactory()
            ->createServerRequest('POST', '/users/550e8400-e29b-41d4-a716-446655440000/roles')
            ->withAttribute('id', '550e8400-e29b-41d4-a716-446655440000')
            ->withAttribute('currentUser', $currentUser)
            ->withParsedBody($requestBody);

        $response = new ResponseFactory()->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(204, $result->getStatusCode());
    }

    public function testThrowsForbiddenExceptionWhenUserLacksPermission() : void {
        $logger = $this->createMock(LoggerInterface::class);
        $handler = $this->createMock(SaveUserRoleHandler::class);

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440002'),
            [],
            [],
            50,
        );

        $handler
            ->expects($this->never())
            ->method('handle');

        $action = new CreateUserRoleAction(
            $logger,
            $handler,
        );

        $request = new ServerRequestFactory()
            ->createServerRequest('POST', '/users/550e8400-e29b-41d4-a716-446655440000/roles')
            ->withAttribute('id', '550e8400-e29b-41d4-a716-446655440000')
            ->withAttribute('currentUser', $currentUser)
            ->withParsedBody([
                'roleId' => '660e8400-e29b-41d4-a716-446655440001',
            ]);

        $response = new ResponseFactory()->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }
}
