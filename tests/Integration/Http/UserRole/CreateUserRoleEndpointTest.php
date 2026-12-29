<?php

declare(strict_types=1);

namespace Tests\Integration\Http\UserRole;

use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Uri;
use Tests\Integration\BaseApiTestCases;

final class CreateUserRoleEndpointTest extends BaseApiTestCases {
    private const CURRENT_USER_ID = '550e8400-e29b-41d4-a716-446655440000';
    private const TARGET_USER_ID = '11111111-1111-1111-1111-111111111111';
    private const CURRENT_ROLE_ID = '33333333-3333-3333-3333-333333333333';
    private const TARGET_ROLE_ID = '22222222-2222-2222-2222-222222222222';

    public function testReturns204WhenRequestIsValid() : void {
        $this->seedTargetRole();

        $request = $this->createRequest();

        $response = $this->app->handle($request);

        self::assertSame(204, $response->getStatusCode());

        $this->validateRequest($request);
        $this->validateResponse(
            '/users/{userId}/roles',
            'post',
            $response,
        );
    }

    private function seedTargetRole(int $adminLevel = 1) : void {
        $this->seed('roles', [
            [
                'id' => self::TARGET_ROLE_ID,
                'name' => 'Test Role',
                'description' => 'A test role',
                'admin_level' => $adminLevel,
            ],
        ]);
    }

    private function createRequest(string $roleId = self::TARGET_ROLE_ID) : ServerRequestInterface {
        $requestBody = [
            'roleId' => $roleId,
        ];

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'POST',
                '/users/' . self::TARGET_USER_ID . '/roles',
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'userroles.create')
            ->withHeader('Content-Type', 'application/json');

        $request->getBody()->write(
            json_encode($requestBody, JSON_THROW_ON_ERROR),
        );

        return $request->withParsedBody($requestBody);
    }

    public function testReturns204WhenAssigningRoleAtOwnAdminLevel() : void {
        $this->seedTargetRole(adminLevel: 50);

        $request = $this->createRequest();

        $response = $this->app->handle($request);

        self::assertSame(204, $response->getStatusCode());

        $this->validateResponse(
            '/users/{userId}/roles',
            'post',
            $response,
        );
    }

    public function testReturns403WhenRoleExceedsAdminLevel() : void {
        $this->seedTargetRole(adminLevel: 100);

        $request = $this->createRequest();

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $this->validateResponse(
            '/users/{userId}/roles',
            'post',
            $response,
        );
    }

    public function testReturns403WithoutPermission() : void {
        $this->seedTargetRole();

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
            '/users/{userId}/roles',
            'post',
            $response,
        );
    }

    public function testReturns404WhenUserDoesNotExist() : void {
        $this->seedTargetRole();

        $request = $this->createRequest()
            ->withUri(
                new Uri(
                    '',
                    '',
                    80,
                    '/users/11111111-1111-1111-1111-111111111112/roles',
                ),
            );

        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode());

        $this->validateResponse(
            '/users/{userId}/roles',
            'post',
            $response,
        );
    }

    public function testReturns400WithInvalidId() : void {
        $this->seedTargetRole();

        $request = $this->createRequest()
            ->withUri(
                new Uri(
                    '',
                    '',
                    80,
                    '/users/11111111/roles',
                ),
            );

        $response = $this->app->handle($request);

        self::assertSame(400, $response->getStatusCode());

        $this->validateResponse(
            '/users/{userId}/roles',
            'post',
            $response,
        );
    }

    public function testReturns401WithoutAuthentication() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'POST',
                '/users/' . self::TARGET_USER_ID . '/roles',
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
            '/users/{userId}/roles',
            'post',
            $response,
        );
    }

    public function testReturns403WhenAssigningRoleToSelfBelowAdminLevel100() : void {
        $this->seedTargetRole();

        $requestBody = [
            'roleId' => self::TARGET_ROLE_ID,
        ];

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'POST',
                '/users/' . self::CURRENT_USER_ID . '/roles',
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'userroles.create')
            ->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $count = $this->connection
            ->executeQuery(
                'SELECT COUNT(*) FROM user_roles WHERE user_id = ? AND role_id = ?',
                [self::CURRENT_USER_ID, self::TARGET_ROLE_ID],
            )
            ->fetchOne();

        self::assertSame(0, (int)$count);

        $this->validateResponse(
            '/users/{userId}/roles',
            'post',
            $response,
        );
    }

    public function testReturns204WhenAdminLevel100AssignsRoleToSelf() : void {
        $this->seedTargetRole();

        $this->connection->update(
            'roles',
            ['admin_level' => 100],
            ['id' => self::CURRENT_ROLE_ID],
        );

        $requestBody = [
            'roleId' => self::TARGET_ROLE_ID,
        ];

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'POST',
                '/users/' . self::CURRENT_USER_ID . '/roles',
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'userroles.create')
            ->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(204, $response->getStatusCode());

        $count = $this->connection
            ->executeQuery(
                'SELECT COUNT(*) FROM user_roles WHERE user_id = ? AND role_id = ?',
                [self::CURRENT_USER_ID, self::TARGET_ROLE_ID],
            )
            ->fetchOne();

        self::assertSame(1, (int)$count);

        $this->validateResponse(
            '/users/{userId}/roles',
            'post',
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
        ]);

        $this->seed('user_roles', [
            [
                'user_id' => self::CURRENT_USER_ID,
                'role_id' => self::CURRENT_ROLE_ID,
            ],
        ]);
    }
}
