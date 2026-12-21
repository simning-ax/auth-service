<?php

declare(strict_types=1);

namespace Tests\Integration\Http\User;

use Doctrine\DBAL\Exception;
use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;
use Tests\Integration\OpenApi\OpenApiValidator;

final class DeleteUserEndpointTest extends BaseApiTestCases {
    /**
     * @throws Exception
     */
    public function testReturns204WhenUserExists() : void {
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

        $request = new ServerRequestFactory()
            ->createServerRequest(
                'DELETE',
                '/users/550e8400-e29b-41d4-a716-446655440000',
            )
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000')
        ;

        $response = $this->app->handle($request);

        self::assertSame(
            204,
            $response->getStatusCode(),
        );

        self::assertSame(
            '',
            (string)$response->getBody(),
        );

        $count = $this->connection
            ->executeQuery(
                'SELECT COUNT(*) FROM users WHERE id = ? and deleted_at IS NULL',
                ['550e8400-e29b-41d4-a716-446655440000'],
            )
            ->fetchOne();

        self::assertSame(0, (int)$count);

        $this->validateRequest($request);
        $this->validateResponse(
            '/users/{id}',
            'delete',
            $response,
        );
    }

    public function testReturns404WhenUserDoesNotExist() : void {
        $this->loadSchema('users');
        $this->loadSchema('roles');
        $this->loadSchema('user_roles');

        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/550e8400-e29b-41d4-a716-446655440000',
            )
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000')
        ;

        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode(), );

        $validator = new OpenApiValidator();

        $validator->validateResponse('/users/{id}', 'delete', $response, );
    }
    public function testReturns401WithoutAuthentication(): void
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/users/550e8400-e29b-41d4-a716-446655440000',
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
            'delete',
            $response,
        );
    }
}
