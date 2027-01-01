<?php


declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\DataTransportObjects\Health\HealthDTO;
use Doctrine\DBAL\Connection;
use Throwable;

class HealthService {
    public function __construct(
        private Connection $connection,
    ) {
    }

    public function getHealth() : HealthDTO {
        $database = [
            'status' => 'ok',
            'lastMigration' => null,
            'lastSeeding' => null,
        ];

        try {
            $this->connection->executeQuery('SELECT 1');
            $database['lastMigration'] = $this->getLastMigration();
            $database['lastSeeding'] = $this->getLastSeeding();
        } catch (Throwable $e) {
            $database['status'] = 'error';
            $database['message'] = $this->getDatabaseErrorMessage($e);
        }

        $status = $database['status'] === 'ok'
            ? 'ok'
            : 'degraded';

        return new HealthDTO(
            $status,
            'auth-service',
            $this->getVersion(),
            $this->getRuntime(),
            $database,
        );
    }

    private function getVersion() : string {
        return trim(
            file_get_contents(
                dirname(__DIR__, 3) . '/VERSION',
            ) ?: 'unknown',
        );
    }

    /**
     * @return array<string, string|null>
     */
    private function getRuntime() : array {
        $startedAt = getenv('CONTAINER_STARTED_AT');

        return [
            'startedAt' => $startedAt !== false && $startedAt !== ''
                ? $startedAt
                : null,
            'phpVersion' => PHP_VERSION,
        ];
    }

    private function getDatabaseErrorMessage(Throwable $exception) : string {
        $current = $exception;

        while ($current !== null) {
            $code = (int)$current->getCode();

            switch ($code) {
                case 1146:
                    return 'En obligatorisk databastabell saknas';
                case 1045:
                    return 'Felaktiga inloggningsuppgifter';

                case 1049:
                    return 'Databasen finns inte';

                case 2002:
                case 2003:
                    return 'Databasservern kan inte nås';
            }

            $current = $current->getPrevious();
        }

        return 'Okänt databasfel';
    }

    private function getLastMigration() : ?string {
        $result = $this->connection->fetchOne('SELECT MAX(end_time) FROM phinxlog');

        return $result === false || $result === null
            ? null
            : (string)$result;
    }

    private function getLastSeeding() : ?string {
        $result = $this->connection->fetchOne('SELECT MAX(executed_at) FROM seed_log');

        return $result === false || $result === null
            ? null
            : (string)$result;
    }
}
