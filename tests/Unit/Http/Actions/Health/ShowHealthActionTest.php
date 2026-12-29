<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Actions\Health;

use App\Application\Services\HealthService;
use App\Domain\DataTransportObjects\Health\HealthDTO;
use App\Http\Actions\Health\ShowHealthAction;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class ShowHealthActionTest extends TestCase {
    public function testReturnsHealthPayload() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $dto = new HealthDTO(
            'ok',
            'auth-service',
            '1.1.9',
            [
                'startedAt' => '2026-12-29T16:20:10Z',
                'phpVersion' => '8.5.14',
            ],
            [
                'status' => 'ok',
                'lastMigration' => '20261227120000',
                'lastSeeding' => null,
            ],
        );

        $healthService = $this->createMock(HealthService::class);

        $healthService
            ->expects($this->once())
            ->method('getHealth')
            ->willReturn($dto);

        $action = new ShowHealthAction(
            $logger,
            $healthService,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/health');

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());

        $payload = json_decode(
            (string)$result->getBody(),
            true,
        );

        self::assertIsArray($payload);
        self::assertSame(200, $payload['statusCode']);
        self::assertSame('ok', $payload['data']['status']);
        self::assertSame('auth-service', $payload['data']['service']);
        self::assertSame('1.1.9', $payload['data']['version']);

        self::assertSame(
            '2026-12-29T16:20:10Z',
            $payload['data']['runtime']['startedAt'],
        );

        self::assertSame(
            '8.5.14',
            $payload['data']['runtime']['phpVersion'],
        );

        self::assertSame('ok', $payload['data']['database']['status']);

        self::assertSame(
            '20261227120000',
            $payload['data']['database']['lastMigration'],
        );

        self::assertNull(
            $payload['data']['database']['lastSeeding'],
        );
    }

    public function testReturns503WhenHealthIsDegraded() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $dto = new HealthDTO(
            'degraded',
            'auth-service',
            '1.1.9',
            [
                'startedAt' => '2026-12-29T16:20:10Z',
                'phpVersion' => '8.5.14',
            ],
            [
                'status' => 'error',
                'lastMigration' => null,
                'lastSeeding' => null,
                'message' => 'Felaktiga inloggningsuppgifter',
            ],
        );

        $healthService = $this->createMock(HealthService::class);

        $healthService
            ->expects($this->once())
            ->method('getHealth')
            ->willReturn($dto);

        $action = new ShowHealthAction(
            $logger,
            $healthService,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/health');

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(503, $result->getStatusCode());

        $payload = json_decode(
            (string)$result->getBody(),
            true,
        );

        self::assertIsArray($payload);
        self::assertSame(503, $payload['statusCode']);
        self::assertSame('degraded', $payload['data']['status']);
        self::assertSame('error', $payload['data']['database']['status']);

        self::assertSame(
            'Felaktiga inloggningsuppgifter',
            $payload['data']['database']['message'],
        );

        self::assertNull($payload['data']['database']['lastMigration']);
        self::assertNull($payload['data']['database']['lastSeeding']);
    }
}
