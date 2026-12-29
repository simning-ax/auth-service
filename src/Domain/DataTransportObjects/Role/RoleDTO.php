<?php

declare(strict_types=1);

namespace App\Domain\DataTransportObjects\Role;

use App\Domain\Entities\Role;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\RoleId;
use JsonSerializable;

readonly class RoleDTO implements JsonSerializable {
    /**
     * @param string[] $permissions
     */
    private function __construct(
        private RoleId $id,
        private string $name,
        private string $description,
        private int $adminLevel,
        private ?DateTimeValue $updatedAt,
        private DateTimeValue $createdAt,
        private array $permissions = [],
    ) {
    }

    public static function fromRole(Role $role) : self {
        return new self(
            $role->getId(),
            $role->getName(),
            $role->getDescription(),
            $role->getAdminLevel(),
            $role->getUpdatedAt(),
            $role->getCreatedAt(),
        );
    }

    /**
     * @param string[] $permissions
     */
    public function withPermissions(array $permissions) : self {
        return new self(
            $this->id,
            $this->name,
            $this->description,
            $this->adminLevel,
            $this->updatedAt,
            $this->createdAt,
            $permissions,
        );
    }

    /**
     * @return array<string, string|int|string[]|null>
     */
    public function jsonSerialize() : array {
        return [
            'id' => $this->id->toString(),
            'name' => $this->name,
            'description' => $this->description,
            'adminLevel' => $this->adminLevel,
            'permissions' => $this->permissions,
            'updatedAt' => $this->updatedAt?->toISOString(),
            'createdAt' => $this->createdAt->toISOString(),
        ];
    }
}
