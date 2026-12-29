<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Handlers\Role;

use App\Application\Handlers\Role\GetRoleHandler;
use App\Domain\DataTransportObjects\Role\RoleDTO;
use App\Domain\Entities\Role;
use App\Domain\Enums\Permission;
use App\Domain\Exception\NotFoundException;
use App\Domain\Repositories\RoleRepository;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\RoleId;
use PHPUnit\Framework\TestCase;

final class GetRoleHandlerTest extends TestCase {
    private function createRole(
        string $id = '550e8400-e29b-41d4-a716-446655440000',
        string $name = 'A',
    ) : Role {
        return new Role(
            new RoleId($id),
            $name,
            'User',
            1,
            new DateTimeValue('2026-01-01 10:00:00'),
            null,
        );
    }

    public function testGetAllReturnsRoleDTOs() : void {
        $role1 = $this->createRole();
        $role2 = $this->createRole('660e8400-e29b-41d4-a716-446655440000', 'B');

        $permissions1 = [Permission::USER_READ->value, Permission::USER_CREATE->value, ];
        $permissions2 = [Permission::ROLE_READ->value, ];

        $repository = $this->createMock(RoleRepository::class);
        $repository
            ->expects($this->once())
            ->method('getAll')
            ->willReturn([$role1, $role2]);

        $repository
            ->expects($this->exactly(2))
            ->method('getPermissions')
            ->willReturnCallback(
                static function (RoleId $roleId) use (
                    $role1,
                    $role2,
                    $permissions1,
                    $permissions2,
                ) : array {
                    return match ($roleId->toString()) {
                        $role1->getId()->toString() => $permissions1,
                        $role2->getId()->toString() => $permissions2,
                        default => [],
                    };
                },
            );

        $handler = new GetRoleHandler($repository);

        $result = $handler->getAll();

        self::assertCount(2, $result);

        self::assertInstanceOf(RoleDTO::class, $result[0]);
        self::assertInstanceOf(RoleDTO::class, $result[1]);
        self::assertSame($permissions1, $result[0]->jsonSerialize()['permissions']);
        self::assertSame($permissions2, $result[1]->jsonSerialize()['permissions']);
    }

    public function testGetAllReturnsEmptyArrayWhenNoRoles() : void {
        $repository = $this->createMock(RoleRepository::class);
        $repository
            ->expects($this->once())
            ->method('getAll')
            ->willReturn([]);

        $repository
            ->expects($this->never())
            ->method('getPermissions');

        $handler = new GetRoleHandler($repository);

        $result = $handler->getAll();

        self::assertSame([], $result);
    }

    public function testGetByIdReturnsRoleDTO() : void {
        $role = $this->createRole();

        $permissions = [
            Permission::USER_READ->value,
            Permission::ROLE_READ->value,
        ];

        $repository = $this->createMock(RoleRepository::class);
        $repository
            ->expects($this->once())
            ->method('getById')
            ->with($role->getId())
            ->willReturn($role);

        $repository
            ->expects($this->once())
            ->method('getPermissions')
            ->with($role->getId())
            ->willReturn($permissions);

        $handler = new GetRoleHandler($repository);

        $result = $handler->getById($role->getId());

        self::assertInstanceOf(RoleDTO::class, $result);

        $data = $result->jsonSerialize();

        self::assertSame($role->getId()->toString(), $data['id']);
        self::assertSame($permissions, $data['permissions']);
    }

    public function testGetByIdReturnsEmptyPermissionsWhenRoleHasNone() : void {
        $role = $this->createRole();

        $repository = $this->createMock(RoleRepository::class);
        $repository
            ->expects($this->once())
            ->method('getById')
            ->willReturn($role);

        $repository
            ->expects($this->once())
            ->method('getPermissions')
            ->with($role->getId())
            ->willReturn([]);

        $handler = new GetRoleHandler($repository);

        $result = $handler->getById($role->getId());

        self::assertSame([], $result->jsonSerialize()['permissions']);
    }

    public function testGetByIdThrowsRoleNotFoundException() : void {
        $repository = $this->createMock(RoleRepository::class);
        $repository
            ->expects($this->once())
            ->method('getById')
            ->willThrowException(
                new NotFoundException('Role not found'),
            );

        $repository
            ->expects($this->never())
            ->method('getPermissions');

        $handler = new GetRoleHandler($repository);

        $this->expectException(NotFoundException::class);

        $handler->getById(new RoleId('550e8400-e29b-41d4-a716-446655440000'));
    }
}
