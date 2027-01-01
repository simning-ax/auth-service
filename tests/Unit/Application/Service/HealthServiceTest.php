<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Service;

use App\Application\Services\HealthService;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class HealthServiceTest extends TestCase {
    public function testReturnsOkWhenDatabaseIsReachable() : void {
        $connection = $this->createMock(Connection::class);

        $connection
            ->expects($this->once())
            ->method('executeQuery')
            ->with('SELECT 1');

        $connection
            ->expects($this->exactly(2))
            ->method('fetchOne')
            ->willReturnCallback(
                static function (string $sql) : string {
                    if (str_contains($sql, 'FROM phinxlog')) {
                        return '2026-12-27 12:00:00';
                    }

                    if (str_contains($sql, 'FROM seed_log')) {
                        return '2026-12-29 14:30:00';
                    }

                    throw new RuntimeException('Unexpected SQL: ' . $sql, );
                },
            );

        $service = new HealthService($connection);

        $data = $service->getHealth()->jsonSerialize();

        self::assertSame('ok', $data['status']);
        self::assertSame('auth-service', $data['service']);

        self::assertArrayHasKey('runtime', $data);
        self::assertArrayHasKey('startedAt', $data['runtime']);
        self::assertSame(PHP_VERSION, $data['runtime']['phpVersion']);

        self::assertSame('ok', $data['database']['status']);
        self::assertSame('2026-12-27 12:00:00', $data['database']['lastMigration']);
        self::assertSame('2026-12-29 14:30:00', $data['database']['lastSeeding']);
    }

    public function testReturnsDegradedWhenDatabaseIsNotReachable() : void {
        $connection = $this->createMock(Connection::class);

        $connection
            ->expects($this->once())
            ->method('executeQuery')
            ->with('SELECT 1')
            ->willThrowException(
                new RuntimeException('Database unavailable', 2002),
            );

        $connection
            ->expects($this->never())
            ->method('fetchOne');

        $service = new HealthService($connection);

        $data = $service->getHealth()->jsonSerialize();

        self::assertSame('degraded', $data['status']);
        self::assertSame('error', $data['database']['status']);
        self::assertSame(
            'Databasservern kan inte nås',
            $data['database']['message'],
        );
        self::assertNull($data['database']['lastMigration']);
    }

    public function testReturnsDegradedWhenDatabaseCredentialsAreInvalid() : void {
        $connection = $this->createMock(Connection::class);

        $connection
            ->method('executeQuery')
            ->willThrowException(
                new RuntimeException('Access denied', 1045),
            );

        $service = new HealthService($connection);

        $data = $service->getHealth()->jsonSerialize();

        self::assertSame('degraded', $data['status']);
        self::assertSame(
            'Felaktiga inloggningsuppgifter',
            $data['database']['message'],
        );
    }

    public function testReturnsDegradedWhenDatabaseDoesNotExist() : void {
        $connection = $this->createMock(Connection::class);

        $connection
            ->method('executeQuery')
            ->willThrowException(
                new RuntimeException('Unknown database', 1049),
            );

        $service = new HealthService($connection);

        $data = $service->getHealth()->jsonSerialize();

        self::assertSame('degraded', $data['status']);
        self::assertSame(
            'Databasen finns inte',
            $data['database']['message'],
        );
    }

    public function testReturnsDegradedWhenMigrationTableIsMissing() : void {
        $connection = $this->createMock(Connection::class);

        $connection
            ->expects($this->once())
            ->method('executeQuery')
            ->with('SELECT 1');

        $connection
            ->expects($this->once())
            ->method('fetchOne')
            ->willThrowException(
                new RuntimeException(
                    "Table 'auth.phinxlog' doesn't exist",
                    1146,
                ),
            );

        $service = new HealthService($connection);

        $data = $service->getHealth()->jsonSerialize();

        self::assertSame('degraded', $data['status']);
        self::assertSame('error', $data['database']['status']);
        self::assertSame(
            'En obligatorisk databastabell saknas',
            $data['database']['message'],
        );
        self::assertNull($data['database']['lastMigration']);
    }

    public function testReturnsDegradedWhenSeedLogTableIsMissing() : void {
        $connection = $this->createMock(Connection::class);

        $connection
            ->expects($this->once())
            ->method('executeQuery')
            ->with('SELECT 1');

        $connection
            ->expects($this->exactly(2))
            ->method('fetchOne')
            ->willReturnCallback(
                static function (string $sql) : string {
                    if (str_contains($sql, 'phinxlog')) {
                        return '2026-12-27 12:00:00';
                    }

                    throw new RuntimeException(
                        "Table 'auth.seed_log' doesn't exist",
                        1146,
                    );
                },
            );

        $service = new HealthService($connection);

        $data = $service->getHealth()->jsonSerialize();

        self::assertSame('degraded', $data['status']);
        self::assertSame('error', $data['database']['status']);
        self::assertNull($data['database']['lastSeeding']);
    }

    public function testReturnsOkWhenMigrationTableIsEmpty() : void {
        $connection = $this->createMock(Connection::class);

        $connection
            ->expects($this->once())
            ->method('executeQuery')
            ->with('SELECT 1');

        $connection->
        expects($this->exactly(2))
            ->method('fetchOne')
            ->willReturn(null);

        $service = new HealthService($connection);

        $data = $service->getHealth()->jsonSerialize();

        self::assertSame('ok', $data['status']);
        self::assertSame('ok', $data['database']['status']);
        self::assertNull($data['database']['lastMigration']);
        self::assertNull($data['database']['lastSeeding']);
    }
}
