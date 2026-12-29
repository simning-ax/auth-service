<?php

declare(strict_types=1);

namespace Http\Actions\Role;

use App\Application\Handlers\Role\GetRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\Role\RoleDTO;
use App\Domain\Entities\Role;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\Role\GetAllRolesAction;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class GetAllRolesActionTest extends TestCase {
    public function testReturnsAllRoles() : void {
        $logger = $this->createMock(LoggerInterface::class);
        $roles = [];
        $role = new Role(
            new RoleId('550e8400-e29b-41d4-a716-446655440000'),
            'A',
            'User',
            1,
            new DateTimeValue('2026-06-10 10:00:00'),
            null,
        );
        $roles[] = RoleDTO::fromRole($role);

        $role = new Role(
            new RoleId('660e8400-e29b-41d4-a716-446655440000'),
            'B',
            'User',
            2,
            new DateTimeValue('2026-06-10 10:00:00'),
            null,
        );
        $roles[] = RoleDTO::fromRole($role);

        $handler = $this->createMock(GetRoleHandler::class);

        $handler
            ->expects($this->once())
            ->method('getAll')
            ->willReturn($roles);

        $action = new GetAllRolesAction($logger, $handler);

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/roles')
            ->withAttribute(
                'currentUser',
                new CurrentUser(
                    new UserId('550e8400-e29b-41d4-a716-446655440000'),
                    [],
                    [Permission::ROLE_READ->value],
                    50,
                ),
            );

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());

        $payload = $this->decodeJsonResponse($result);

        self::assertArrayHasKey('data', $payload);

        self::assertIsArray($payload['data']);

        self::assertCount(2, $payload['data']);

        self::assertSame('A', $payload['data'][0]['name']);
        self::assertSame('B', $payload['data'][1]['name']);
    }

    /**
     * @param ResponseInterface $response
     * @return array<string, mixed>
     */
    private function decodeJsonResponse($response) : array {
        $body = (string)$response->getBody();

        self::assertNotSame('', $body);

        $decoded = json_decode($body, true);

        self::assertIsArray($decoded);

        return $decoded;
    }

    public function testAllowsUserWithReadPermission() : void {
        $logger = $this->createMock(LoggerInterface::class);
        $handler = $this->createMock(GetRoleHandler::class);

        $handler
            ->expects($this->once())
            ->method('getAll')
            ->willReturn([]);

        $action = new GetAllRolesAction($logger, $handler);

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::ROLE_READ->value],
            50,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/roles')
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
        $logger = $this->createMock(LoggerInterface::class);
        $handler = $this->createMock(GetRoleHandler::class);

        $handler
            ->expects($this->never())
            ->method('getAll');

        $action = new GetAllRolesAction($logger, $handler);

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            [],
            50,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/roles')
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }
}
