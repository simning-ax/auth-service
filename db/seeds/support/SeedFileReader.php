<?php

declare(strict_types=1);

namespace Seed\support;

use RuntimeException;

class SeedFileReader {
    /**
     * @return list<array<string, mixed>>
     */
    public function read(string $filePath) : array {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException(
                'Seedfilen finns inte eller kan inte läsas: ' . $filePath,
            );
        }

        return match (strtolower(pathinfo($filePath, PATHINFO_EXTENSION))) {
            'json' => $this->readJson($filePath),
            'csv' => $this->readCsv($filePath),
            default => throw new RuntimeException(
                'Filformatet stöds inte: ' . $filePath,
            ),
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readJson(string $filePath) : array {
        $content = file_get_contents($filePath);

        if ($content === false) {
            throw new RuntimeException('Kunde inte läsa JSON-filen');
        }

        $rows = json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        return $this->validateRows($rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readCsv(string $filePath) : array {
        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            throw new RuntimeException('Kunde inte öppna CSV-filen');
        }

        try {
            $headers = fgetcsv($handle, 0, ',', '"', '');

            if ($headers === false) {
                return [];
            }

            $rows = [];

            while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if (count($values) !== count($headers)) {
                    throw new RuntimeException(
                        'Felaktigt antal kolumner i CSV-filen',
                    );
                }

                $rows[] = array_combine($headers, $values);
            }

            return $this->validateRows($rows);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function validateRows(mixed $rows) : array {
        if (!is_array($rows) || !array_is_list($rows)) {
            throw new RuntimeException(
                'Seedfilen måste innehålla en lista med poster',
            );
        }

        foreach ($rows as $row) {
            if (!is_array($row) || array_is_list($row)) {
                throw new RuntimeException(
                    'Varje seedpost måste innehålla namngivna kolumner',
                );
            }
        }

        return $rows;
    }
}
