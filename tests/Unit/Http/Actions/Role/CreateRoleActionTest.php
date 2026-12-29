<?php

declare(strict_types=1);

namespace Http\Actions\Role;

use App\Application\Commands\Role\CreateRoleCommand;
use App\Application\Handlers\Role\CreateRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\Role\RoleDTO;
use App\Domain\Entities\Role;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\RoleAlreadyExistsException;
use App\Domain\Exception\ValidationException;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\Role\CreateRoleAction;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class CreateRoleActionTest extends TestCase {
    /**
     * @param Permission[] $permissions
     */
    private function createCurrentUser(
        array $permissions = [Permission::ROLE_CREATE],
        int $maxAdminLevel = 50,
    ) : CurrentUser {
        return new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            array_map(
                static fn (Permission $permission) : string => $permission->value,
                $permissions,
            ),
            $maxAdminLevel,
        );
    }

    /**
     * @param string[] $permissions
     * @return array<string,mixed>
     */
    private function createRequestBody(
        array $permissions = [],
        int $adminLevel = 1,
    ) : array {
        return [
            'name' => 'User',
            'description' => 'Name',
            'adminLevel' => $adminLevel,
            'permissions' => $permissions,
        ];
    }

    public function testCreatesRoleAndReturns201WhenRequestBodyIsValid() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $permissions = [
            Permission::USER_READ->value,
            Permission::ROLE_READ->value,
        ];

        $role = new Role(
            new RoleId('550e8400-e29b-41d4-a716-446655440000'),
            'User',
            'Name',
            1,
            new DateTimeValue('2026-06-10 10:00:00'),
            null,
        );

        $dto = RoleDTO::fromRole($role)
            ->withPermissions($permissions);

        $handler = $this->createMock(CreateRoleHandler::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with(
                $this->callback(
                    static fn (CreateRoleCommand $command) : bool =>
                        $command->name === 'User'
                        && $command->description === 'Name'
                        && $command->adminLevel === 1
                        && $command->permissions === $permissions,
                ),
            )
            ->willReturn($dto);

        $action = new CreateRoleAction($logger, $handler);

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withParsedBody($this->createRequestBody($permissions))
            ->withAttribute('currentUser', $this->createCurrentUser());

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(201, $result->getStatusCode());

        $payload = $this->decodeJsonResponse($result);

        self::assertSame(201, $payload['statusCode']);
        self::assertArrayHasKey('data', $payload);

        self::assertSame(
            '550e8400-e29b-41d4-a716-446655440000',
            $payload['data']['id'],
        );

        self::assertSame('User', $payload['data']['name']);
        self::assertSame('Name', $payload['data']['description']);
        self::assertSame(1, $payload['data']['adminLevel']);
        self::assertSame($permissions, $payload['data']['permissions']);
    }

    public function testCreatesRoleWithEmptyPermissions() : void {
        $role = new Role(
            new RoleId('550e8400-e29b-41d4-a716-446655440000'),
            'User',
            'Name',
            1,
            new DateTimeValue('2026-06-10 10:00:00'),
            null,
        );

        $dto = RoleDTO::fromRole($role)
            ->withPermissions([]);

        $handler = $this->createMock(CreateRoleHandler::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with(
                $this->callback(
                    static fn (CreateRoleCommand $command) : bool =>
                        $command->permissions === [],
                ),
            )
            ->willReturn($dto);

        $action = new CreateRoleAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withParsedBody($this->createRequestBody())
            ->withAttribute('currentUser', $this->createCurrentUser());

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(201, $result->getStatusCode());

        $payload = $this->decodeJsonResponse($result);

        self::assertSame([], $payload['data']['permissions']);
    }

    public function testCreateRoleAndThrowsExceptionWhenRequestBodyIsInvalid() : void {
        $handler = $this->createMock(CreateRoleHandler::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $action = new CreateRoleAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $requestBody = $this->createRequestBody();
        $requestBody['adminLevel'] = -1;

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withParsedBody($requestBody);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Felaktig indata');

        $action($request, $response, []);
    }

    public function testThrowsValidationExceptionWhenPermissionsAreMissing() : void {
        $handler = $this->createMock(CreateRoleHandler::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $action = new CreateRoleAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $requestBody = $this->createRequestBody();
        unset($requestBody['permissions']);

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withParsedBody($requestBody);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ValidationException::class);

        $action($request, $response, []);
    }

    public function testThrowsValidationExceptionForInvalidPermission() : void {
        $handler = $this->createMock(CreateRoleHandler::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $action = new CreateRoleAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withParsedBody(
                $this->createRequestBody(['invalid.permission']),
            );

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ValidationException::class);

        $action($request, $response, []);
    }

    public function testThrowsRoleAlreadyExistsException() : void {
        $handler = $this->createMock(CreateRoleHandler::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->willThrowException(
                new RoleAlreadyExistsException('Role already exists'),
            );

        $action = new CreateRoleAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withParsedBody($this->createRequestBody())
            ->withAttribute('currentUser', $this->createCurrentUser());

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(RoleAlreadyExistsException::class);

        $action($request, $response, []);
    }

    public function testAllowsCreatingRoleWithinAdminLevel() : void {
        $role = new Role(
            new RoleId('550e8400-e29b-41d4-a716-446655440000'),
            'Trainer',
            'Trainer role',
            10,
            new DateTimeValue('2026-06-10 10:00:00'),
            null,
        );

        $dto = RoleDTO::fromRole($role)
            ->withPermissions([]);

        $handler = $this->createMock(CreateRoleHandler::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->willReturn($dto);

        $action = new CreateRoleAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $requestBody = $this->createRequestBody(adminLevel: 10);
        $requestBody['name'] = 'Trainer';
        $requestBody['description'] = 'Trainer role';

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withParsedBody($requestBody)
            ->withAttribute('currentUser', $this->createCurrentUser());

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(201, $result->getStatusCode());
    }

    public function testThrowsForbiddenWithoutCreatePermission() : void {
        $handler = $this->createMock(CreateRoleHandler::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $action = new CreateRoleAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withParsedBody($this->createRequestBody(adminLevel: 10))
            ->withAttribute(
                'currentUser',
                $this->createCurrentUser(permissions: []),
            );

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonResponse(ResponseInterface $response) : array {
        $body = (string)$response->getBody();

        self::assertNotSame('', $body);

        $decoded = json_decode($body, true);

        self::assertIsArray($decoded);

        return $decoded;
    }
}
