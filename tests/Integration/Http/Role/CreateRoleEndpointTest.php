<?php

declare(strict_types=1);

namespace Tests\Integration\Http\Role;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;

final class CreateRoleEndpointTest extends BaseApiTestCases {
    private const CURRENT_USER_ID = '550e8400-e29b-41d4-a716-446655440000';
    private const ROLE_ID = '11111111-1111-1111-1111-111111111111';

    public function testReturns201WhenRequestIsValid() : void {
        $this->seedCurrentUser();

        $requestBody = [
            'name' => 'Test',
            'description' => 'Test role',
            'adminLevel' => 1,
            'permissions' => [
                'users.read',
                'roles.read',
            ],
        ];
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.create')
            ->withHeader('Content-Type', 'application/json');

        $request->getBody()->write(
            json_encode($requestBody, JSON_THROW_ON_ERROR),
        );

        $request = $request->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(201, $response->getStatusCode());
        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        self::assertSame(
            $requestBody['permissions'],
            $payload['data']['permissions'],
        );

        $roleId = $payload['data']['id'];

        $permissions = $this->connection->fetchFirstColumn(
            'SELECT permission
                     FROM role_permissions
                     WHERE role_id = ?
                     ORDER BY permission',
            [$roleId],
        );

        self::assertEqualsCanonicalizing(
            $requestBody['permissions'],
            $permissions,
        );

        $this->validateRequest($request);
        $this->validateResponse('/roles', 'post', $response);
    }

    public function testReturns201WithEmptyPermissions() : void {
        $this->seedCurrentUser();

        $requestBody = [
            'name' => 'EmptyPermissions',
            'description' => 'Role without permissions',
            'adminLevel' => 1,
            'permissions' => [],
        ];

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.create')
            ->withHeader('Content-Type', 'application/json');

        $request->getBody()->write(
            json_encode($requestBody, JSON_THROW_ON_ERROR),
        );

        $request = $request->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(201, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);
        self::assertSame([], $payload['data']['permissions']);

        $permissions = $this->connection->fetchFirstColumn(
            'SELECT permission FROM role_permissions WHERE role_id = ?',
            [$payload['data']['id']],
        );

        self::assertSame([], $permissions);

        $this->validateRequest($request);
        $this->validateResponse('/roles', 'post', $response);
    }

    public function testReturns422WhenPermissionsAreMissing() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.create')
            ->withParsedBody([
                'name' => 'Test',
                'description' => 'Test role',
                'adminLevel' => 1,
            ]);

        $response = $this->app->handle($request);

        self::assertSame(422, $response->getStatusCode());

        $this->validateResponse('/roles', 'post', $response);
    }

    private function seedCurrentUser() : void {
        $this->loadSchema('users');
        $this->loadSchema('roles');
        $this->loadSchema('user_roles');
        $this->loadSchema('role_permissions');

        $this->seed('users', [
            [
                'id' => self::CURRENT_USER_ID,
                'email' => 'admin@example.com',
                'first_name' => 'Admin',
                'last_name' => 'User',
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
                'deleted_at' => null,
            ],
        ]);

        $this->seed('roles', [
            [
                'id' => self::ROLE_ID,
                'name' => 'Administrator',
                'description' => 'Administrator role',
                'admin_level' => 50,
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
            ],
        ]);

        $this->seed('user_roles', [
            [
                'user_id' => self::CURRENT_USER_ID,
                'role_id' => self::ROLE_ID,
            ],
        ]);
    }

    public function testReturns201WhenCreatingRoleAboveOwnAdminLevel() : void {
        $this->seedCurrentUser();

        $requestBody = [
            'name' => 'Test',
            'description' => 'Test role',
            'adminLevel' => 1,
            'permissions' => [
                'users.read',
                'roles.read',
            ],
        ];

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.create')
            ->withHeader('Content-Type', 'application/json');

        $request->getBody()->write(
            json_encode($requestBody, JSON_THROW_ON_ERROR),
        );

        $request = $request->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(201, $response->getStatusCode());

        $this->validateRequest($request);
        $this->validateResponse('/roles', 'post', $response);
    }

    public function testReturns409WhenRoleAlreadyExists() : void {
        $this->seedCurrentUser();

        $this->seed('roles', [
            [
                'id' => '22222222-2222-2222-2222-222222222222',
                'name' => 'Test',
                'description' => 'Test role',
                'admin_level' => 1,
            ],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.create')
            ->withParsedBody([
                'name' => 'Test',
                'description' => 'Test role',
                'adminLevel' => 1,
                'permissions' => [
                    'users.read',
                    'roles.read',
                ],
            ]);

        $response = $this->app->handle($request);

        self::assertSame(409, $response->getStatusCode());

        $this->validateResponse('/roles', 'post', $response);
    }

    public function testReturns422WhenValidationFails() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.create')
            ->withParsedBody([
                'name' => '',
                'description' => '',
                'adminLevel' => '',
            ]);

        $response = $this->app->handle($request);

        self::assertSame(422, $response->getStatusCode());

        $this->validateResponse('/roles', 'post', $response);
    }

    public function testReturns403WithoutPermission() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles')
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withParsedBody([
                'name' => 'Test',
                'description' => 'Test role',
                'adminLevel' => 1,
                'permissions' => [
                    'users.read',
                    'roles.read',
                ],
            ]);

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);
        self::assertSame(403, $payload['statusCode']);
        self::assertSame(
            'ForbiddenException',
            $payload['error']['type'],
        );

        $this->validateResponse('/roles', 'post', $response);
    }

    public function testReturns401WithoutAuthentication() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/roles');

        $response = $this->app->handle($request);

        self::assertSame(401, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);
        self::assertSame(401, $payload['statusCode']);
        self::assertSame(
            'UnauthorizedException',
            $payload['error']['type'],
        );

        $this->validateResponse('/roles', 'POST', $response);
    }
}
