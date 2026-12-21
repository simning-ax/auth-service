<?php

declare(strict_types=1);

namespace Tests\Integration\Http\User;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;
use Tests\Integration\OpenApi\OpenApiValidator;

final class GetUserEndpointTest extends BaseApiTestCases {
    public function testGetUserReturns200() : void {
        $this->loadSchema('users');
        $this->loadSchema('roles');
        $this->loadSchema('user_roles');

        $this->seed('users', [
            [
                'id' => '550e8400-e29b-41d4-a716-446655440000',
                'email' => 'test@example.com',
                'first_name' => 'User',
                'last_name' => 'Name',
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
                'deleted_at' => null,
            ],
        ]);

        $this->seed('roles', [
            [
                'id' => '11111111-1111-1111-1111-111111111111',
                'name' => 'User',
                'description' => 'Regular user',
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
            ],
        ]);

        $this->seed('user_roles', [
            [
                'user_id' => '550e8400-e29b-41d4-a716-446655440000',
                'role_id' => '11111111-1111-1111-1111-111111111111',
            ],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/users/550e8400-e29b-41d4-a716-446655440000',
            )
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000')
        ;

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertSame(
            '550e8400-e29b-41d4-a716-446655440000',
            $payload['data']['id'],
        );

        $this->validateRequest($request);
        $this->validateResponse(
            '/users/{id}',
            'get',
            $response,
        );
    }

    public function testGetUserReturns400WhenIdIsNotAUuid() : void {
        $this->loadSchema('users');

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/users/invalid-id',
            )
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000')
        ;

        $response = $this->app->handle($request);

        self::assertSame(400, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        $validator = new OpenApiValidator();

        $validator->validateResponse(
            '/users/{id}',
            'get',
            $response,
        );
    }

    public function testGetUserReturns404WhenUserDoesNotExist() : void {
        $this->loadSchema('users');

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/users/550e8400-e29b-41d4-a716-446655440000',
            )
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000')
        ;

        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode());

        $validator = new OpenApiValidator();

        $validator->validateResponse(
            '/users/{id}',
            'get',
            $response,
        );
    }
    public function testReturns401WithoutAuthentication(): void
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/users',
            );

        $response = $this->app->handle($request);

        self::assertSame(
            401,
            $response->getStatusCode(),
        );

        $payload = json_decode(
            (string) $response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        self::assertSame(
            401,
            $payload['statusCode'],
        );

        self::assertSame(
            'UnauthorizedException',
            $payload['error']['type'],
        );

        $this->validateResponse(
            '/users/{id}',
            'get',
            $response,
        );
    }
}
