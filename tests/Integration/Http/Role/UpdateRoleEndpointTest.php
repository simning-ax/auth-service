<?php

declare(strict_types=1);

namespace Tests\Integration\Http\Role;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;

final class UpdateRoleEndpointTest extends BaseApiTestCases {
    private const CURRENT_USER_ID = '550e8400-e29b-41d4-a716-446655440000';
    private const CURRENT_ROLE_ID = '11111111-1111-1111-1111-111111111111';
    private const TARGET_ROLE_ID = '22222222-2222-2222-2222-222222222222';
    private const OTHER_ROLE_ID = '33333333-3333-3333-3333-333333333333';

    public function testReturns200WhenRequestIsValid() : void {
        $this->seedCurrentUser();
        $this->seedTargetRole();

        $requestBody = $this->createRequestBody();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/roles/' . self::TARGET_ROLE_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.update')
            ->withHeader('Content-Type', 'application/json');

        $request->getBody()->write(
            json_encode($requestBody, JSON_THROW_ON_ERROR),
        );

        $request = $request->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $this->validateRequest($request);
        $this->validateResponse('/roles/{id}', 'put', $response);
    }

    private function seedCurrentUser() : void {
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

    private function seedTargetRole(
        int $adminLevel = 1,
        string $name = 'Old role',
    ) : void {
        $this->seed('roles', [
            [
                'id' => self::TARGET_ROLE_ID,
                'name' => $name,
                'description' => 'Old Description',
                'admin_level' => $adminLevel,
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function createRequestBody(
        string $roleId = self::TARGET_ROLE_ID,
        string $name = 'New role',
        int $adminLevel = 1,
    ) : array {
        return [
            'id' => $roleId,
            'name' => $name,
            'description' => 'New Description',
            'adminLevel' => $adminLevel,
            'createdAt' => '2026-06-10T10:00:00+00:00',
            'updatedAt' => null,
        ];
    }

    public function testReturns200WhenUpdatingRoleAtOwnAdminLevel() : void {
        $this->seedCurrentUser();
        $this->seedTargetRole(adminLevel: 50);

        $requestBody = $this->createRequestBody(
            adminLevel: 50,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/roles/' . self::TARGET_ROLE_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.update')
            ->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $this->validateResponse('/roles/{id}', 'put', $response);
    }

    public function testReturns403WhenUpdatingRoleAboveOwnAdminLevel() : void {
        $this->seedCurrentUser();
        $this->seedTargetRole(adminLevel: 100);

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/roles/' . self::TARGET_ROLE_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.update')
            ->withParsedBody(
                $this->createRequestBody(adminLevel: 100),
            );

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $this->validateResponse('/roles/{id}', 'put', $response);
    }

    public function testReturns403WithoutPermission() : void {
        $this->seedCurrentUser();
        $this->seedTargetRole();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/roles/' . self::TARGET_ROLE_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withParsedBody($this->createRequestBody());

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

        $this->validateResponse('/roles/{id}', 'put', $response);
    }

    public function testReturns404WhenRoleIsNotFound() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/roles/' . self::TARGET_ROLE_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.update')
            ->withParsedBody($this->createRequestBody());

        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode());

        $this->validateResponse('/roles/{id}', 'put', $response);
    }

    public function testReturns409WhenNameAlreadyExists() : void {
        $this->seedCurrentUser();
        $this->seedTargetRole();

        $this->seed('roles', [
            [
                'id' => self::OTHER_ROLE_ID,
                'name' => 'Existing role',
                'description' => 'Existing Description',
                'admin_level' => 1,
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
            ],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/roles/' . self::TARGET_ROLE_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.update')
            ->withParsedBody(
                $this->createRequestBody(name: 'Existing role'),
            );

        $response = $this->app->handle($request);

        self::assertSame(409, $response->getStatusCode());

        $this->validateResponse('/roles/{id}', 'put', $response);
    }

    public function testReturns422WhenValidationFails() : void {
        $this->seedCurrentUser();
        $this->seedTargetRole();

        $requestBody = $this->createRequestBody();
        $requestBody['description'] = '';
        $requestBody['adminLevel'] = -1;

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/roles/' . self::TARGET_ROLE_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'roles.update')
            ->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(422, $response->getStatusCode());

        $this->validateResponse('/roles/{id}', 'put', $response);
    }

    public function testReturns401WithoutAuthentication() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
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

        $this->validateResponse('/roles/{id}', 'put', $response);
    }
}
