<?php


declare(strict_types=1);

namespace Tests\Integration\Http\Health;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;

final class ShowHealthEndpointTest extends BaseApiTestCases {
    public function testReturns200() : void {
        $this->loadSchema('phinxlog');
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'GET',
                '/health',
            );

        $response = $this->app->handle($request);

        self::assertSame(
            200,
            $response->getStatusCode(),
        );

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        self::assertArrayHasKey(
            'data',
            $payload,
        );

        self::assertIsArray(
            $payload['data'],
        );

        self::assertArrayHasKey(
            'status',
            $payload['data'],
        );

        self::assertArrayHasKey(
            'service',
            $payload['data'],
        );

        self::assertArrayHasKey(
            'version',
            $payload['data'],
        );

        self::assertArrayHasKey('runtime', $payload['data']);
        self::assertArrayHasKey('database', $payload['data']);

        self::assertSame('ok', $payload['data']['status']);
        self::assertSame('ok', $payload['data']['database']['status']);

        self::assertArrayHasKey(
            'startedAt',
            $payload['data']['runtime'],
        );

        self::assertSame(
            PHP_VERSION,
            $payload['data']['runtime']['phpVersion'],
        );

        self::assertArrayHasKey(
            'lastMigration',
            $payload['data']['database'],
        );

        self::assertNull(
            $payload['data']['database']['lastSeeding'],
        );

        self::assertSame(
            'auth-service',
            $payload['data']['service'],
        );

        self::assertContains(
            $payload['data']['status'],
            ['ok', 'degraded'],
        );

        $this->validateResponse(
            '/health',
            'get',
            $response,
        );
    }

    public function testReturns503WhenMigrationTableIsMissing() : void {
        // Migrationstabellen ska inte finnas i testdatabasen
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/health');

        $response = $this->app->handle($request);

        self::assertSame(503, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        self::assertSame(503, $payload['statusCode']);
        self::assertSame('degraded', $payload['data']['status']);
        self::assertSame('auth-service', $payload['data']['service']);

        self::assertSame(
            'error',
            $payload['data']['database']['status'],
        );

        self::assertSame(
            'Migreringstabellen finns inte',
            $payload['data']['database']['message'],
        );

        self::assertNull(
            $payload['data']['database']['lastMigration'],
        );

        self::assertNull(
            $payload['data']['database']['lastSeeding'],
        );

        self::assertArrayHasKey(
            'runtime',
            $payload['data'],
        );

        $this->validateResponse(
            '/health',
            'get',
            $response,
        );
    }
}
