<?php

declare(strict_types=1);

namespace App\Domain\DataTransportObjects\Health;

use JsonSerializable;

class HealthDTO implements JsonSerializable {
    /**
     * @param array<string, string|null> $runtime
     * @param array<string, string|null> $database
     */
    public function __construct(
        private string $status,
        private string $service,
        private string $version,
        private array $runtime,
        private array $database,
    ) {
    }

    public function getStatus() : string {
        return $this->status;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize() : array {
        return [
            'status' => $this->status,
            'service' => $this->service,
            'version' => $this->version,
            'runtime' => $this->runtime,
            'database' => $this->database,
        ];
    }
}
