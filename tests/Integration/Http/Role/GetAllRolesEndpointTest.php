<?php

declare(strict_types=1);

namespace Tests\Integration\Http\Roles;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;

final class GetAllRolesEndpointTest extends BaseApiTestCases {
    private const CURRENT_USER_ID = '550e8400-e29b-41d4-a716-446655440000';
    private const CURRENT_ROLE_ID = '11111111-1111-1111-1111-111111111111';

    public function testReturnsAllRoles() : void {
        $this->seedCurrentUser();

        $this->seed('roles', [
            [
                'id' => '22222222-2222-2222-2222-222222222222',
                'name' => 'Role 1',
                'description' => 'Description for Role 1',
                'admin_level' => 1,
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
            ],
            [
                'id' => '33333333-3333-3333-3333-333333333333',
                'name' => 'Role 2',
                'description' => 'Description for Role 2',
                'admin_level' => 2,
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
            ],
        ]);
        $this->seed('role_permissions', [
            [
                'role_id' => '22222222-2222-2222-2222-222222222222',
                'permission' => 'users.read',
            ],
            [
                'role_id' => '22222222-2222-2222-2222-222222222222',
                'permission' => 'users.update',
            ],
            [
                'role_id' => '33333333-3333-3333-3333-333333333333',
                'permission' => 'roles.read',
            ],
        ]);
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/roles')
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.read');

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);
        self::assertSame(200, $payload['statusCode']);
        self::assertCount(3, $payload['data']);
        $rolesById = [];

        foreach ($payload['data'] as $role) {
            $rolesById[$role['id']] = $role;
        }

        self::assertSame(
            [],
            $rolesById[self::CURRENT_ROLE_ID]['permissions'],
        );

        self::assertSame(
            [
                'users.read',
                'users.update',
            ],
            $rolesById['22222222-2222-2222-2222-222222222222']['permissions'],
        );

        self::assertSame(
            ['roles.read'],
            $rolesById['33333333-3333-3333-3333-333333333333']['permissions'],
        );

        $this->validateResponse('/roles', 'get', $response);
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
                'id' => self::CURRENT_ROLE_ID,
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
                'role_id' => self::CURRENT_ROLE_ID,
            ],
        ]);
    }

    public function testReturnsOnlyCurrentUserRoleWhenNoOtherRolesExist() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/roles')
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.read');

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);
        self::assertCount(1, $payload['data']);

        self::assertSame(
            self::CURRENT_ROLE_ID,
            $payload['data'][0]['id'],
        );
        self::assertSame(
            [],
            $payload['data'][0]['permissions'],
        );

        $this->validateResponse('/roles', 'get', $response);
    }

    public function testReturns403WithoutPermission() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/roles')
            ->withHeader('X-User-Id', self::CURRENT_USER_ID);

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

        $this->validateResponse('/roles', 'get', $response);
    }

    public function testReturns401WithoutAuthentication() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/roles');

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

        $this->validateResponse('/roles', 'get', $response);
    }
}
