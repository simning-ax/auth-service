<?php

declare(strict_types=1);

namespace Tests\Integration\Http\User;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;

final class PermanentlyDeleteUserEndpointTest extends BaseApiTestCases {
    private const CURRENT_USER_ID = '550e8400-e29b-41d4-a716-446655440000';
    private const OTHER_USER_ID = '550e8400-e29b-41d4-a716-446655440001';
    private const ROLE_ID = '11111111-1111-1111-1111-111111111111';
    private const HIGH_ROLE_ID = '22222222-2222-2222-2222-222222222222';

    public function testReturns204WhenUserExists() : void {
        $this->seedCurrentUser();
        $this->seedOtherUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/' . self::OTHER_USER_ID . '/permanent',
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader(
                'X-Service-Permissions',
                'users.delete.permanent',
            );

        $response = $this->app->handle($request);

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('', (string)$response->getBody());

        $count = $this->connection
            ->executeQuery(
                'SELECT COUNT(*) FROM users WHERE id = ?',
                [self::OTHER_USER_ID],
            )
            ->fetchOne();

        self::assertSame(0, (int)$count);

        $this->validateRequest($request);
        $this->validateResponse(
            '/users/{id}/permanent',
            'delete',
            $response,
        );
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

    private function seedOtherUser() : void {
        $this->seed('users', [
            [
                'id' => self::OTHER_USER_ID,
                'email' => 'other@example.com',
                'first_name' => 'Other',
                'last_name' => 'User',
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
                'deleted_at' => null,
            ],
        ]);
    }

    public function testReturns404WhenUserDoesNotExist() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/' . self::OTHER_USER_ID . '/permanent',
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader(
                'X-Service-Permissions',
                'users.delete.permanent',
            );

        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode());

        $this->validateResponse(
            '/users/{id}/permanent',
            'delete',
            $response,
        );
    }

    public function testReturns403WithoutDeletePermission() : void {
        $this->seedCurrentUser();
        $this->seedOtherUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/' . self::OTHER_USER_ID . '/permanent',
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

        $this->validateResponse(
            '/users/{id}/permanent',
            'delete',
            $response,
        );
    }

    public function testReturns403WhenDeletingSelf() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/' . self::CURRENT_USER_ID . '/permanent',
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader(
                'X-Service-Permissions',
                'users.delete.permanent',
            );

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $this->validateResponse(
            '/users/{id}/permanent',
            'delete',
            $response,
        );
    }

    public function testReturns403WhenUserHasRoleAboveAdminLevel() : void {
        $this->seedCurrentUser();
        $this->seedOtherUser();

        $this->seed('roles', [
            [
                'id' => self::HIGH_ROLE_ID,
                'name' => 'SuperAdministrator',
                'description' => 'Super administrator role',
                'admin_level' => 100,
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
            ],
        ]);

        $this->seed('user_roles', [
            [
                'user_id' => self::OTHER_USER_ID,
                'role_id' => self::HIGH_ROLE_ID,
            ],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/' . self::OTHER_USER_ID . '/permanent',
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader(
                'X-Service-Permissions',
                'users.delete.permanent',
            );

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $this->validateResponse(
            '/users/{id}/permanent',
            'delete',
            $response,
        );
    }

    public function testReturns401WithoutAuthentication() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/' . self::OTHER_USER_ID . '/permanent',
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
            '/users/{id}/permanent',
            'delete',
            $response,
        );
    }
}
