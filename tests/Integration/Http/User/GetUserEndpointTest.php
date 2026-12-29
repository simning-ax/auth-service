<?php

declare(strict_types=1);

namespace Tests\Integration\Http\User;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;

final class GetUserEndpointTest extends BaseApiTestCases {
    private const CURRENT_USER_ID = '550e8400-e29b-41d4-a716-446655440000';
    private const OTHER_USER_ID = '550e8400-e29b-41d4-a716-446655440001';
    private const ROLE_ID = '11111111-1111-1111-1111-111111111111';

    public function testGetOwnUserReturns200WithoutPermission() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/users/' . self::CURRENT_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID);

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        self::assertSame(
            self::CURRENT_USER_ID,
            $payload['data']['id'],
        );

        $this->validateRequest($request);
        $this->validateResponse('/users/{id}', 'get', $response);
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
                'admin_level' => 100,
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

    public function testGetOtherUserReturns200WithPermission() : void {
        $this->seedCurrentUser();
        $this->seedOtherUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/users/' . self::OTHER_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'users.read');

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        self::assertSame(
            self::OTHER_USER_ID,
            $payload['data']['id'],
        );

        $this->validateRequest($request);
        $this->validateResponse('/users/{id}', 'get', $response);
    }

    private function seedOtherUser() : void {
        $this->seed('users', [
            [
                'id' => self::OTHER_USER_ID,
                'email' => 'test@example.com',
                'first_name' => 'User',
                'last_name' => 'Name',
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
                'deleted_at' => null,
            ],
        ]);
    }

    public function testGetOtherUserReturns403WithoutPermission() : void {
        $this->seedCurrentUser();
        $this->seedOtherUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/users/' . self::OTHER_USER_ID,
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

        $this->validateResponse('/users/{id}', 'get', $response);
    }

    public function testGetUserReturns400WhenIdIsNotAUuid() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/users/invalid-id',
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'users.read');

        $response = $this->app->handle($request);

        self::assertSame(400, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        $this->validateResponse('/users/{id}', 'get', $response);
    }

    public function testGetUserReturns404WhenUserDoesNotExist() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/users/' . self::OTHER_USER_ID,
            )
            ->withHeader('X-User-Id', self::CURRENT_USER_ID)
            ->withHeader('X-Service-Permissions', 'users.read');

        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode());

        $this->validateResponse('/users/{id}', 'get', $response);
    }

    public function testReturns401WithoutAuthentication() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/users/' . self::OTHER_USER_ID,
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

        $this->validateResponse('/users/{id}', 'get', $response);
    }
}
