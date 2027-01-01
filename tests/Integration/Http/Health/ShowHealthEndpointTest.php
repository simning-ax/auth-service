<?php


declare(strict_types=1);

namespace Tests\Integration\Http\Health;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;

final class ShowHealthEndpointTest extends BaseApiTestCases {
    public function testReturns200() : void {
        $this->loadSchema('phinxlog');
        $this->loadSchema('seed_log');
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
            'En obligatorisk databastabell saknas',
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

    public function testReturnsLastMigrationAndSeeding() : void {
        $this->loadSchema('phinxlog');
        $this->loadSchema('seed_log');

        $this->seed('phinxlog', [
            [
                'version' => 20261227120000,
                'migration_name' => 'CreateRolesTable',
                'start_time' => '2026-12-27 11:59:00',
                'end_time' => '2026-12-27 12:00:00',
                'breakpoint' => 0,
            ],
        ]);

        $this->seed('seed_log', [
            [
                'seeder' => 'RoleSeeder',
                'executed_at' => '2026-12-27 12:00:00',
                'inserted_rows' => 5,
            ],
            [
                'seeder' => 'RoleSeeder',
                'executed_at' => '2026-12-29 14:30:00',
                'inserted_rows' => 2,
            ],
        ]);

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/health');

        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);

        self::assertSame('ok', $payload['data']['status']);
        self::assertSame('ok', $payload['data']['database']['status']);

        self::assertSame(
            '2026-12-27 12:00:00',
            $payload['data']['database']['lastMigration'],
        );

        self::assertSame(
            '2026-12-29 14:30:00',
            $payload['data']['database']['lastSeeding'],
        );

        $this->validateResponse(
            '/health',
            'get',
            $response,
        );
    }
}
