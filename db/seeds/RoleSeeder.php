<?php

declare(strict_types=1);

namespace Seed;

require_once __DIR__ . '/support/SeedFileReader.php';

use Phinx\Seed\AbstractSeed;
use RuntimeException;
use Seed\support\SeedFileReader;
use Throwable;

class RoleSeeder extends AbstractSeed {
    /**
     * Run Method.
     *
     * Write your database seeder using this method.
     *
     * More information on writing seeders is available here:
     * https://book.cakephp.org/phinx/0/en/seeding.html
     */
    public function run() : void {
        $filePath = __DIR__ . '/data/roles.json';
        $rows = new SeedFileReader()->read($filePath);

        if ($rows === []) {
            return;
        }

        $adapter = $this->getAdapter();
        $connection = $adapter->getConnection();
        $insertedRows = 0;

        $adapter->beginTransaction();

        try {
            $statement = $connection->prepare(
                'SELECT 1 FROM roles WHERE id = ? LIMIT 1',
            );

            foreach ($rows as $index => $row) {
                try {
                    if (
                        !array_key_exists('id', $row)
                        || $row['id'] === null
                        || $row['id'] === ''
                    ) {
                        throw new RuntimeException(
                            'Primärnyckeln id saknas',
                        );
                    }

                    // Hoppa över roller som redan finns
                    $statement->execute([$row['id']]);

                    $exists = $statement->fetchColumn() !== false;
                    $statement->closeCursor();

                    if ($exists) {
                        continue;
                    }

                    // Infoga ny roll
                    $this->table('roles')
                        ->insert($row)
                        ->saveData();

                    $insertedRows++;
                } catch (Throwable $e) {
                    throw new RuntimeException(
                        sprintf(
                            'Seedning misslyckades för post #%d i %s: %s. Data: %s',
                            $index + 1,
                            $filePath,
                            $e->getMessage(),
                            json_encode(
                                $row,
                                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                            ),
                        ),
                        0,
                        $e,
                    );
                }
            }

            // Logga endast om nya poster har infogats
            if ($insertedRows > 0) {
                $this->table('seed_log')
                    ->insert([
                        'seeder' => static::class,
                        'executed_at' => date('Y-m-d H:i:s'),
                        'inserted_rows' => $insertedRows,
                    ])
                    ->saveData();
            }

            $adapter->commitTransaction();
        } catch (Throwable $e) {
            $adapter->rollbackTransaction();
            throw $e;
        }
    }
}
