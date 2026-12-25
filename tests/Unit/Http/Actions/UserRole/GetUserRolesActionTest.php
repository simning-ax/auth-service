<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Actions\UserRole;

use App\Application\Handlers\UserRole\GetUserRolesHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\Role\RoleDTO;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\UserRole\GetUserRolesAction;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class GetUserRolesActionTest extends TestCase {
    public function testReturnsRolesAnd200WhenUserExists() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $roleDto = $this->createMock(RoleDTO::class);

        $handler = $this->createMock(GetUserRolesHandler::class);

        $handler
            ->expects($this->once())
            ->method('getRoles')
            ->with(
                $this->callback(
                    static function (UserId $userId) : bool {
                        return $userId->toString()
                            === '550e8400-e29b-41d4-a716-446655440000';
                    },
                ),
            )
            ->willReturn([$roleDto]);

        $action = new GetUserRolesAction(
            $logger,
            $handler,
        );

        $currentUser = new CurrentUser(
            new UserId('660e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::USER_ROLE_READ->value],
            50,
        );

        $request = new ServerRequestFactory()
            ->createServerRequest('GET', '/users/550e8400-e29b-41d4-a716-446655440000/roles')
            ->withAttribute('id', '550e8400-e29b-41d4-a716-446655440000')
            ->withAttribute('currentUser', $currentUser);

        $response = new ResponseFactory()->createResponse();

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

    public function testReturnsEmptyArrayWhenUserHasNoRoles() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $handler = $this->createMock(GetUserRolesHandler::class);

        $handler
            ->expects($this->once())
            ->method('getRoles')
            ->willReturn([]);

        $action = new GetUserRolesAction(
            $logger,
            $handler,
        );

        $currentUser = new CurrentUser(
            new UserId('660e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::USER_ROLE_READ->value],
            50,
        );

        $request = new ServerRequestFactory()
            ->createServerRequest('GET', '/users/550e8400-e29b-41d4-a716-446655440000/roles')
            ->withAttribute('id', '550e8400-e29b-41d4-a716-446655440000')
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());

        $payload = $this->decodeJsonResponse($result);

        self::assertSame([], $payload['data']);
    }

    public function testAllowsUserToReadOwnRoles() : void {
        $userId = '550e8400-e29b-41d4-a716-446655440000';

        $handler = $this->createMock(GetUserRolesHandler::class);
        $handler
            ->expects($this->once())
            ->method('getRoles')
            ->with(new UserId($userId))
            ->willReturn([]);

        $action = new GetUserRolesAction($this->createMock(LoggerInterface::class), $handler, );

        $currentUser = new CurrentUser(
            new UserId($userId),
            [],
            [],
            0,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', "/users/$userId/roles")
            ->withAttribute('id', $userId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());
    }

    public function testAllowsUserWithReadPermissionToReadOtherUsersRoles() : void {
        $userId = '660e8400-e29b-41d4-a716-446655440000';

        $handler = $this->createMock(GetUserRolesHandler::class);
        $handler
            ->expects($this->once())
            ->method('getRoles')
            ->with(new UserId($userId))
            ->willReturn([]);

        $action = new GetUserRolesAction(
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
            ->createServerRequest('GET', "/users/$userId/roles")
            ->withAttribute('id', $userId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());
    }

    public function testThrowsForbiddenWhenReadingOtherUsersRolesWithoutPermission() : void {
        $userId = '660e8400-e29b-41d4-a716-446655440000';

        $handler = $this->createMock(GetUserRolesHandler::class);

        $handler
            ->expects($this->never())
            ->method('getRoles');

        $action = new GetUserRolesAction(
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
            ->createServerRequest('GET', "/users/$userId/roles")
            ->withAttribute('id', $userId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }
}
