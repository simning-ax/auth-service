<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Actions\UserRole;

use App\Application\Handlers\UserRole\GetUserRolesHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\User\UserDTO;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\UserRole\GetRoleUsersAction;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class GetRoleUsersActionTest extends TestCase {
    public function testReturnsUsersAnd200WhenRoleExists() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $userDto = $this->createMock(UserDTO::class);

        $handler = $this->createMock(GetUserRolesHandler::class);

        $handler
            ->expects($this->once())
            ->method('getUsers')
            ->with(
                $this->callback(
                    static function (RoleId $roleId) : bool {
                        return $roleId->toString()
                            === '550e8400-e29b-41d4-a716-446655440000';
                    },
                ),
            )
            ->willReturn([$userDto]);

        $action = new GetRoleUsersAction(
            $logger,
            $handler,
        );

        $currentUser = new CurrentUser(
            new UserId('660e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::USER_ROLE_READ->value],
            50,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/roles/550e8400-e29b-41d4-a716-446655440000/users')
            ->withAttribute('id', '550e8400-e29b-41d4-a716-446655440000')
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());

        $payload = $this->decodeJsonResponse($result);

        self::assertSame(200, $payload['statusCode']);

        self::assertArrayHasKey('data', $payload);

        self::assertCount(1, $payload['data']);
    }

    /**
     * @return array<string,mixed>
     */
    private function decodeJsonResponse(ResponseInterface $response) : array {
        $body = (string)$response->getBody();

        self::assertNotSame('', $body);

        $decoded = json_decode($body, true);

        self::assertIsArray($decoded);

        return $decoded;
    }

    public function testReturnsEmptyArrayWhenRoleHasNoUsers() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $handler = $this->createMock(GetUserRolesHandler::class);
        $handler
            ->expects($this->once())
            ->method('getUsers')
            ->willReturn([]);

        $action = new GetRoleUsersAction(
            $logger,
            $handler,
        );

        $currentUser = new CurrentUser(
            new UserId('660e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::USER_ROLE_READ->value],
            50,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/roles/550e8400-e29b-41d4-a716-446655440000/users')
            ->withAttribute('id', '550e8400-e29b-41d4-a716-446655440000')
            ->withAttribute('currentUser', $currentUser);

        $response = new ResponseFactory()->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());

        $payload = $this->decodeJsonResponse($result);

        self::assertSame([], $payload['data']);
    }

    public function testAllowsUserWithReadPermission() : void {
        $roleId = '660e8400-e29b-41d4-a716-446655440000';

        $handler = $this->createMock(GetUserRolesHandler::class);
        $handler
            ->expects($this->once())
            ->method('getUsers')
            ->with(new RoleId($roleId))
            ->willReturn([]);

        $action = new GetRoleUsersAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::USER_ROLE_READ->value],
            50,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', "/roles/$roleId/users")
            ->withAttribute('id', $roleId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());

        $payload = json_decode(
            (string)$result->getBody(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame([], $payload['data']);
    }

    public function testThrowsForbiddenWithoutReadPermission() : void {
        $roleId = '660e8400-e29b-41d4-a716-446655440000';

        $handler = $this->createMock(GetUserRolesHandler::class);
        $handler
            ->expects($this->never())
            ->method('getUsers');

        $action = new GetRoleUsersAction(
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
            ->createServerRequest('GET', "/roles/$roleId/users")
            ->withAttribute('id', $roleId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }
}
