<?php

declare(strict_types=1);

namespace Tests\Integration\Http\Role;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;

final class GetRoleEndpointTest extends BaseApiTestCases {
    private const CURRENT_USER_ID = '550e8400-e29b-41d4-a716-446655440000';
    private const CURRENT_ROLE_ID = '11111111-1111-1111-1111-111111111111';
    private const TARGET_ROLE_ID = '22222222-2222-2222-2222-222222222222';

    public function testGetRoleReturns200() : void {
        $this->seedCurrentUser();
        $this->seedTargetRole();
        $permissions = [
            'users.read',
            'roles.read',
        ];

        $this->seed('role_permissions', [
            [
                'role_id' => self::TARGET_ROLE_ID,
                'permission' => 'users.read',
            ],
            [
                'role_id' => self::TARGET_ROLE_ID,
                'permission' => 'roles.read',
            ],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/roles/' . self::TARGET_ROLE_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.read');

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        self::assertSame(
            self::TARGET_ROLE_ID,
            $payload['data']['id'],
        );

        sort($permissions);
        self::assertSame(
            $permissions,
            array_values($payload['data']['permissions']),
        );

        $this->validateResponse('/roles/{id}', 'get', $response);
    }

    public function testGetRoleReturnsEmptyPermissionsWhenRoleHasNone() : void {
        $this->seedCurrentUser();
        $this->seedTargetRole();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/roles/' . self::TARGET_ROLE_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.read');

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        self::assertSame(
            [],
            $payload['data']['permissions'],
        );

        $this->validateResponse('/roles/{id}', 'get', $response);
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

    private function seedTargetRole() : void {
        $this->seed('roles', [
            [
                'id' => self::TARGET_ROLE_ID,
                'name' => 'Test Role',
                'description' => 'A test role',
                'admin_level' => 1,
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
            ],
        ]);
    }

    public function testGetRoleReturns400WhenIdIsNotAUuid() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/roles/invalid-id',
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.read');

        $response = $this->app->handle($request);

        self::assertSame(400, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        $this->validateResponse('/roles/{id}', 'get', $response);
    }

    public function testGetRoleReturns404WhenRoleDoesNotExist() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/roles/' . self::TARGET_ROLE_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.read');

        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode());

        $this->validateResponse('/roles/{id}', 'get', $response);
    }

    public function testReturns403WithoutPermission() : void {
        $this->seedCurrentUser();
        $this->seedTargetRole();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/roles/' . self::TARGET_ROLE_ID,
            )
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

        $this->validateResponse('/roles/{id}', 'get', $response);
    }

    public function testReturns401WithoutAuthentication() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/roles/' . self::TARGET_ROLE_ID,
            );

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

        $this->validateResponse('/roles/{id}', 'get', $response);
    }
}
