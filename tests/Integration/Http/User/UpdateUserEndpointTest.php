<?php

declare(strict_types=1);

namespace Tests\Integration\Http\User;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;

final class UpdateUserEndpointTest extends BaseApiTestCases {
    private const CURRENT_USER_ID = '550e8400-e29b-41d4-a716-446655440000';
    private const OTHER_USER_ID = '550e8400-e29b-41d4-a716-446655440001';
    private const ROLE_ID = '11111111-1111-1111-1111-111111111111';

    public function testReturns200WhenUpdatingOwnUserWithoutRoleChanges() : void {
        $this->seedCurrentUser();

        $requestBody = $this->createRequestBody(
            self::CURRENT_USER_ID,
            'admin@example.com',
            [self::ROLE_ID],
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::CURRENT_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('Content-Type', 'application/json');

        $request->getBody()->write(json_encode($requestBody, JSON_THROW_ON_ERROR));
        $request = $request->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $this->validateRequest($request);
        $this->validateResponse('/users/{id}', 'put', $response);
    }

    private function seedCurrentUser(int $adminLevel = 50) : void {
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
                'id' => self::ROLE_ID,
                'name' => 'Administrator',
                'description' => 'Administrator role',
                'admin_level' => $adminLevel,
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

    /**
     * @param string[] $roles
     * @return array<string, mixed>
     */
    private function createRequestBody(
        string $userId,
        string $email,
        array $roles = [],
    ) : array {
        return [
            'id' => $userId,
            'email' => $email,
            'firstName' => 'New',
            'lastName' => 'Name',
            'createdAt' => '2026-06-10T10:00:00+00:00',
            'updatedAt' => null,
            'deletedAt' => null,
            'roles' => $roles,
        ];
    }

    public function testReturns200WhenUpdatingOtherUserWithPermission() : void {
        $this->seedCurrentUser();
        $this->seedOtherUser();

        $requestBody = $this->createRequestBody(
            self::OTHER_USER_ID,
            'other@example.com',
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::OTHER_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'users.update')
            ->withHeader('Content-Type', 'application/json');

        $request->getBody()->write(json_encode($requestBody, JSON_THROW_ON_ERROR));
        $request = $request->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $this->validateRequest($request);
        $this->validateResponse('/users/{id}', 'put', $response);
    }

    private function seedOtherUser(
        string $email = 'other@example.com',
    ) : void {
        $this->seed('users', [
            [
                'id' => self::OTHER_USER_ID,
                'email' => $email,
                'first_name' => 'Other',
                'last_name' => 'User',
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
                'deleted_at' => null,
            ],
        ]);
    }

    public function testReturns403WhenUpdatingOtherUserWithoutPermission() : void {
        $this->seedCurrentUser();
        $this->seedOtherUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::OTHER_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withParsedBody(
                $this->createRequestBody(
                    self::OTHER_USER_ID,
                    'other@example.com',
                ),
            );

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $this->validateResponse('/users/{id}', 'put', $response);
    }

    public function testReturns403WhenChangingOwnRolesBelowAdminLevel100() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::CURRENT_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'userroles.delete')
            ->withParsedBody(
                $this->createRequestBody(
                    self::CURRENT_USER_ID,
                    'admin@example.com',
                    [],
                ),
            );

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $this->validateResponse('/users/{id}', 'put', $response);
    }

    public function testReturns403WhenAddingRoleWithoutPermission() : void {
        $this->seedCurrentUser();
        $this->seedOtherUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::OTHER_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'users.update')
            ->withParsedBody(
                $this->createRequestBody(
                    self::OTHER_USER_ID,
                    'other@example.com',
                    [self::ROLE_ID],
                ),
            );

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $this->validateResponse('/users/{id}', 'put', $response);
    }

    public function testReturns403WhenRemovingRoleWithoutPermission() : void {
        $this->seedCurrentUser();
        $this->seedOtherUser();

        $this->seed('user_roles', [
            [
                'user_id' => self::OTHER_USER_ID,
                'role_id' => self::ROLE_ID,
            ],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::OTHER_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'users.update')
            ->withParsedBody(
                $this->createRequestBody(
                    self::OTHER_USER_ID,
                    'other@example.com',
                    [],
                ),
            );

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $this->validateResponse('/users/{id}', 'put', $response);
    }

    public function testReturns404WhenUserIsNotFound() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::OTHER_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'users.update')
            ->withParsedBody(
                $this->createRequestBody(
                    self::OTHER_USER_ID,
                    'noone@example.com',
                ),
            );

        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode());

        $this->validateResponse('/users/{id}', 'put', $response);
    }

    public function testReturns409WhenEmailAlreadyExists() : void {
        $this->seedCurrentUser();
        $this->seedOtherUser();

        $this->seed('users', [
            [
                'id' => '22222222-2222-2222-2222-222222222222',
                'email' => 'existing@example.com',
                'first_name' => 'Existing',
                'last_name' => 'User',
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
                'deleted_at' => null,
            ],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::OTHER_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'users.update')
            ->withParsedBody(
                $this->createRequestBody(
                    self::OTHER_USER_ID,
                    'existing@example.com',
                ),
            );

        $response = $this->app->handle($request);

        self::assertSame(409, $response->getStatusCode());

        $this->validateResponse('/users/{id}', 'put', $response);
    }

    public function testReturns422WhenValidationFails() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::CURRENT_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withParsedBody(
                $this->createRequestBody(
                    self::CURRENT_USER_ID,
                    'invalid-email',
                    [self::ROLE_ID],
                ),
            );

        $response = $this->app->handle($request);

        self::assertSame(422, $response->getStatusCode());

        $this->validateResponse('/users/{id}', 'put', $response);
    }

    public function testReturns401WithoutAuthentication() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::CURRENT_USER_ID,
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

        $this->validateResponse('/users/{id}', 'put', $response);
    }

    public function testReturns403WhenAssigningRoleAboveOwnAdminLevel() : void {
        $this->seedCurrentUser();
        $this->seedOtherUser();

        $this->seed('roles', [
            [
                'id' => '22222222-2222-2222-2222-222222222222',
                'name' => 'SuperAdministrator',
                'description' => 'Super administrator role',
                'admin_level' => 100,
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
            ],
        ]);

        $requestBody = $this->createRequestBody(
            self::OTHER_USER_ID,
            'other@example.com',
            [
                '22222222-2222-2222-2222-222222222222',
            ],
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::OTHER_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader(
                'X-Service-Permissions',
                'users.update,userroles.create',
            )
            ->withHeader('Content-Type', 'application/json');

        $request->getBody()->write(
            json_encode($requestBody, JSON_THROW_ON_ERROR),
        );

        $request = $request->withParsedBody($requestBody);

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

        $this->validateResponse('/users/{id}', 'put', $response);
    }

    public function testReturns200WhenAdminLevel100ChangesOwnRoles() : void {
        $this->seedCurrentUser(100);

        $this->seed('roles', [
            [
                'id' => '22222222-2222-2222-2222-222222222222',
                'name' => 'SuperAdministrator',
                'description' => 'Super administrator role',
                'admin_level' => 100,
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
            ],
        ]);

        $requestBody = $this->createRequestBody(
            self::CURRENT_USER_ID,
            'admin@example.com',
            [
                self::ROLE_ID,
                '22222222-2222-2222-2222-222222222222',
            ],
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'PUT',
                '/users/' . self::CURRENT_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader(
                'X-Service-Permissions',
                'userroles.create',
            )
            ->withHeader('Content-Type', 'application/json');

        $request->getBody()->write(
            json_encode($requestBody, JSON_THROW_ON_ERROR),
        );

        $request = $request->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        self::assertSame(
            [
                self::ROLE_ID,
                '22222222-2222-2222-2222-222222222222',
            ],
            $payload['data']['roles'],
        );

        $this->validateRequest($request);
        $this->validateResponse('/users/{id}', 'put', $response);
    }
}
