<?php

declare(strict_types=1);

namespace Tests\Integration\Http\UserRole;

use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;

final class DeleteUserRolesEndpointTest extends BaseApiTestCases {
    private const CURRENT_USER_ID = '550e8400-e29b-41d4-a716-446655440000';
    private const TARGET_USER_ID = '11111111-1111-1111-1111-111111111111';
    private const CURRENT_ROLE_ID = '33333333-3333-3333-3333-333333333333';
    private const TARGET_ROLE_ID = '22222222-2222-2222-2222-222222222222';
    private const OTHER_ROLE_ID = '44444444-4444-4444-4444-444444444444';

    public function testReturns204WhenRequestIsValid() : void {
        $request = $this->createRequest();

        $response = $this->app->handle($request);

        self::assertSame(204, $response->getStatusCode());

        $count = $this->connection
            ->executeQuery(
                'SELECT COUNT(*) FROM user_roles WHERE user_id = ? AND role_id = ?',
                [self::TARGET_USER_ID, self::TARGET_ROLE_ID],
            )
            ->fetchOne();

        self::assertSame(0, (int)$count);

        $this->validateRequest($request);
        $this->validateResponse(
            '/users/{userId}/roles/{roleId}',
            'delete',
            $response,
        );
    }

    private function createRequest(
        string $userId = self::TARGET_USER_ID,
        string $roleId = self::TARGET_ROLE_ID,
    ) : ServerRequestInterface {
        return (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/' . $userId . '/roles/' . $roleId,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'userroles.delete');
    }

    public function testReturns204WhenRemovingRoleAtOwnAdminLevel() : void {
        $this->connection->update(
            'roles',
            ['admin_level' => 50],
            ['id' => self::TARGET_ROLE_ID],
        );

        $request = $this->createRequest();

        $response = $this->app->handle($request);

        self::assertSame(204, $response->getStatusCode());

        $this->validateResponse(
            '/users/{userId}/roles/{roleId}',
            'delete',
            $response,
        );
    }

    public function testReturns403WhenRoleExceedsAdminLevel() : void {
        $this->connection->update(
            'roles',
            ['admin_level' => 100],
            ['id' => self::TARGET_ROLE_ID],
        );

        $request = $this->createRequest();

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $this->validateResponse(
            '/users/{userId}/roles/{roleId}',
            'delete',
            $response,
        );
    }

    public function testReturns403WithoutPermission() : void {
        $request = $this->createRequest()
            ->withoutHeader('X-Service-Permissions');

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

        $this->validateResponse(
            '/users/{userId}/roles/{roleId}',
            'delete',
            $response,
        );
    }

    public function testReturns403WhenRemovingOwnRoleBelowAdminLevel100() : void {
        $request = $this->createRequest(
            self::CURRENT_USER_ID,
            self::CURRENT_ROLE_ID,
        );

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $this->validateResponse(
            '/users/{userId}/roles/{roleId}',
            'delete',
            $response,
        );
    }

    public function testReturns204WhenAdminLevel100RemovesOwnRole() : void {
        $this->connection->update(
            'roles',
            ['admin_level' => 100],
            ['id' => self::CURRENT_ROLE_ID],
        );

        $request = $this->createRequest(
            self::CURRENT_USER_ID,
            self::CURRENT_ROLE_ID,
        );

        $response = $this->app->handle($request);

        self::assertSame(204, $response->getStatusCode());

        $count = $this->connection
            ->executeQuery(
                'SELECT COUNT(*) FROM user_roles WHERE user_id = ? AND role_id = ?',
                [self::CURRENT_USER_ID, self::CURRENT_ROLE_ID],
            )
            ->fetchOne();

        self::assertSame(0, (int)$count);

        $this->validateResponse(
            '/users/{userId}/roles/{roleId}',
            'delete',
            $response,
        );
    }

    public function testReturns404WhenUserDoesNotExist() : void {
        $request = $this->createRequest(
            '11111111-1111-1111-1111-111111111113',
        );

        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode());

        $this->validateResponse(
            '/users/{userId}/roles/{roleId}',
            'delete',
            $response,
        );
    }

    public function testReturns404WhenRoleDoesNotExist() : void {
        $request = $this->createRequest(
            self::TARGET_USER_ID,
            '55555555-5555-5555-5555-555555555555',
        );

        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode());

        $this->validateResponse(
            '/users/{userId}/roles/{roleId}',
            'delete',
            $response,
        );
    }

    public function testReturns404WhenRecordDoesNotExist() : void {
        $request = $this->createRequest(
            self::TARGET_USER_ID,
            self::OTHER_ROLE_ID,
        );

        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode());

        $this->validateResponse(
            '/users/{userId}/roles/{roleId}',
            'delete',
            $response,
        );
    }

    public function testReturns400WithInvalidId() : void {
        $request = $this->createRequest(
            '11111111',
        );

        $response = $this->app->handle($request);

        self::assertSame(400, $response->getStatusCode());

        $this->validateResponse(
            '/users/{userId}/roles/{roleId}',
            'delete',
            $response,
        );
    }

    public function testReturns401WithoutAuthentication() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/' . self::TARGET_USER_ID . '/roles/' . self::TARGET_ROLE_ID,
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

        $this->validateResponse(
            '/users/{userId}/roles/{roleId}',
            'delete',
            $response,
        );
    }

    protected function setUp() : void {
        parent::setUp();

        $this->loadSchema('users');
        $this->loadSchema('roles');
        $this->loadSchema('user_roles');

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
            [
                'id' => self::TARGET_USER_ID,
                'email' => 'test@example.com',
                'first_name' => 'Test',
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
            ],
            [
                'id' => self::TARGET_ROLE_ID,
                'name' => 'Test Role',
                'description' => 'A test role',
                'admin_level' => 1,
            ],
            [
                'id' => self::OTHER_ROLE_ID,
                'name' => 'Another test role',
                'description' => 'Another test role',
                'admin_level' => 1,
            ],
        ]);

        $this->seed('user_roles', [
            [
                'user_id' => self::CURRENT_USER_ID,
                'role_id' => self::CURRENT_ROLE_ID,
            ],
            [
                'user_id' => self::TARGET_USER_ID,
                'role_id' => self::TARGET_ROLE_ID,
            ],
        ]);
    }
}
