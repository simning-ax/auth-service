<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\DataTransportObjects\Role;

use App\Domain\DataTransportObjects\Role\RoleDTO;
use App\Domain\Entities\Role;
use App\Domain\Enums\Permission;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\RoleId;
use PHPUnit\Framework\TestCase;

final class RoleDTOTest extends TestCase {
    private function createRole() : Role {
        return new Role(
            new RoleId('550e8400-e29b-41d4-a716-446655440000'),
            'User',
            'Name',
            1,
            new DateTimeValue('2026-01-01 10:00:00'),
            null,
        );
    }

    public function testFromRoleCreatesDto() : void {
        $role = $this->createRole();

        $dto = RoleDTO::fromRole($role);

        $data = $dto->jsonSerialize();

        self::assertSame('550e8400-e29b-41d4-a716-446655440000', $data['id'], );
        self::assertSame('User', $data['name']);
        self::assertSame('Name', $data['description']);
        self::assertSame(1, $data['adminLevel']);
        self::assertSame([], $data['permissions']);
    }

    public function testJsonSerializeReturnsCorrectStructure() : void {
        $role = $this->createRole();

        $dto = RoleDTO::fromRole($role);

        $data = $dto->jsonSerialize();

        self::assertArrayHasKey('id', $data);
        self::assertArrayHasKey('name', $data);
        self::assertArrayHasKey('description', $data);
        self::assertArrayHasKey('adminLevel', $data);
        self::assertArrayHasKey('permissions', $data);
        self::assertArrayHasKey('createdAt', $data);
        self::assertArrayHasKey('updatedAt', $data);
    }

    public function testWithPermissionsIncludesPermissionsInJson() : void {
        $role = $this->createRole();

        $permissions = [
            Permission::USER_READ->value,
            Permission::ROLE_READ->value,
        ];

        $dto = RoleDTO::fromRole($role)
            ->withPermissions($permissions);

        $data = $dto->jsonSerialize();

        self::assertSame($permissions, $data['permissions'], );
    }

    public function testWithPermissionsDoesNotModifyOriginalDto() : void {
        $role = $this->createRole();

        $originalDto = RoleDTO::fromRole($role);

        $newDto = $originalDto->withPermissions([
            Permission::USER_READ->value,
        ]);

        self::assertSame([], $originalDto->jsonSerialize()['permissions'], );
        self::assertSame([Permission::USER_READ->value], $newDto->jsonSerialize()['permissions'], );
        self::assertNotSame($originalDto, $newDto);
    }

    public function testWithEmptyPermissions() : void {
        $role = $this->createRole();

        $dto = RoleDTO::fromRole($role)
            ->withPermissions([]);

        self::assertSame([], $dto->jsonSerialize()['permissions'], );
    }
}
