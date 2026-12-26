<?php

declare(strict_types=1);

namespace Tests\Integration\Http\User;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;
use Tests\Integration\OpenApi\OpenApiValidator;

final class CreateUserEndpointTest extends BaseApiTestCases {
    public function testReturns201WhenRequestIsValid() : void {
        $this->seedCurrentUser();

        $requestBody = [
            'email' => 'test@example.com',
            'firstName' => 'User',
            'lastName' => 'Name',
            'roles' => [],
        ];

        $request = new ServerRequestFactory()
            ->createServerRequest('POST', '/users')
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000')
            ->withHeader('X-Service-Permissions', 'users.create')
            ->withHeader('Content-Type', 'application/json');

        $request->getBody()->write(json_encode($requestBody, JSON_THROW_ON_ERROR));

        $request = $request->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(201, $response->getStatusCode());


        $this->validateRequest($request);
        $this->validateResponse(
            '/users',
            'post',
            $response,
        );
    }

    private function seedCurrentUser() : void {
        $this->loadSchema('users');
        $this->loadSchema('roles');
        $this->loadSchema('user_roles');

        $this->seed('users', [
            [
                'id' => '550e8400-e29b-41d4-a716-446655440000',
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
                'id' => '660e8400-e29b-41d4-a716-446655440000',
                'name' => 'Administrator',
                'description' => 'Administrator role',
                'admin_level' => 100,
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
            ],
        ]);

        $this->seed('user_roles', [
            [
                'user_id' => '550e8400-e29b-41d4-a716-446655440000',
                'role_id' => '660e8400-e29b-41d4-a716-446655440000',
            ],
        ]);
    }

    public function testReturns403WhenUserLacksPermission() : void {
        $this->seedCurrentUser();

        $requestBody = [
            'email' => 'test@example.com',
            'firstName' => 'User',
            'lastName' => 'Name',
            'roles' => [],
        ];

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/users')
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000')
            ->withHeader('X-Service-Permissions', '')
            ->withHeader('Content-Type', 'application/json')
            ->withParsedBody($requestBody);

        $response = $this->app->handle($request);

        self::assertSame(403, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        self::assertSame(
            403,
            $payload['statusCode'],
        );

        self::assertSame(
            'ForbiddenException',
            $payload['error']['type'],
        );

        $this->validateResponse(
            '/users',
            'POST',
            $response,
        );
    }

    public function testReturns409WhenUserAlreadyExists() : void {
        $this->seedCurrentUser();
        $this->seed('users', [
            [
                'id' => '550e8400-e29b-41d4-a716-446655440001',
                'email' => 'test@example.com',
                'first_name' => 'User',
                'last_name' => 'Name',
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => null,
                'deleted_at' => null,
            ],
        ]);

        $request = new ServerRequestFactory()
            ->createServerRequest('POST', '/users')
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000')
            ->withHeader('X-Service-Permissions', 'users.create')
            ->withParsedBody([
                'email' => 'test@example.com',
                'firstName' => 'User',
                'lastName' => 'Name',
            ]);

        $response = $this->app->handle($request);

        self::assertSame(409, $response->getStatusCode());

        $validator = new OpenApiValidator();

        $validator->validateResponse(
            '/users',
            'post',
            $response,
        );
    }

    public function testReturns422WhenValidationFails() : void {
        $this->seedCurrentUser();

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/users')
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000')
            ->withHeader('X-Service-Permissions', 'users.create')
            ->withParsedBody([
                'email' => 'invalid-email',
                'firstName' => '',
                'lastName' => '',
            ]);

        $response = $this->app->handle($request);

        self::assertSame(422, $response->getStatusCode());

        $validator = new OpenApiValidator();

        $validator->validateResponse(
            '/users',
            'post',
            $response,
        );
    }

    public function testReturns401WithoutAuthentication() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'POST',
                '/users',
            );

        $response = $this->app->handle($request);

        self::assertSame(
            401,
            $response->getStatusCode(),
        );

        $payload = json_decode(
            (string)$response->getBody(),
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
            '/users',
            'POST',
            $response,
        );
    }
}
