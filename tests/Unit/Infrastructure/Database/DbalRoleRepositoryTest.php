<?php

declare(strict_types=1);

namespace Infrastructure\Database;

use App\Domain\Entities\Role;
use App\Domain\Enums\Permission;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\RoleAlreadyExistsException;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\RoleId;
use App\Infrastructure\Database\DbalRoleRepository;
use Tests\Unit\Infrastructure\Database\DatabaseBaseTestCase;

final class DbalRoleRepositoryTest extends DatabaseBaseTestCase {
    private DbalRoleRepository $repository;

    protected function setUp() : void {
        parent::setUp();

        $this->loadSchema('roles');
        $this->loadSchema('role_permissions');

        $this->repository = new DbalRoleRepository($this->connection);
    }

    public function testSaveInsertsNewUser() : void {
        $role = $this->createRole();

        $this->repository->save($role);

        $row = $this->connection->fetchAssociative(
            'SELECT * FROM roles WHERE id = :id',
            ['id' => $role->getId()->toString()],
        );

        self::assertNotFalse($row);
        self::assertSame('User', $row['name']);
    }

    private function createRole(?DateTimeValue $updatedAt = null) : Role {
        return new Role(
            new RoleId('550e8400-e29b-41d4-a716-446655440000'),
            'User',
            'Name',
            1,
            new DateTimeValue('2026-01-01 10:00:00'),
            $updatedAt,
        );
    }

    public function testSaveUpdatesExistingRole() : void {
        $role = $this->createRole();

        // First insert
        $this->connection->insert('roles', $role->asDBRow());

        // Modify role
        $role->setName('Updated');
        $role->setUpdatedAt(new DateTimeValue('2026-01-02 10:00:00'));

        $this->repository->save($role);

        $row = $this->connection->fetchAssociative(
            'SELECT * FROM roles WHERE id = :id',
            ['id' => $role->getId()->toString()],
        );

        self::assertNotFalse($row);
        self::assertSame('Updated', $row['name']);
    }

    public function testGetAllReturnsEmptyArrayWhenNoRoles() : void {
        $this->loadSchema('roles');

        $repository = new DbalRoleRepository($this->connection);

        $result = $repository->getAll();

        self::assertSame([], $result);
    }

    public function testGetAllReturnsRoles() : void {
        $this->seed('roles', [
            [
                'id' => '660e8400-e29b-41d4-a716-446655440001',
                'name' => 'Admin',
                'description' => 'Administrator'
                , 'admin_level' => 1,
            ],
            [
                'id' => '660e8400-e29b-41d4-a716-446655440000',
                'name' => 'User',
                'description' => 'Regular user'
                , 'admin_level' => 0,
            ],
        ]);

        $repository = new DbalRoleRepository($this->connection);

        $result = $repository->getAll();

        self::assertCount(2, $result);

        self::assertSame('Admin', $result[0]->getName());
        self::assertSame('User', $result[1]->getName());
    }

    public function testGetByIdReturnsRole() : void {
        $this->loadSchema('roles');

        $this->seed('roles', [
            [
                'id' => '550e8400-e29b-41d4-a716-446655440000',
                'name' => 'User',
                'description' => 'Regular user',
                'admin_level' => 0,
            ],
        ]);

        $repository = new DbalRoleRepository($this->connection);

        $result = $repository->getById(
            new RoleId('550e8400-e29b-41d4-a716-446655440000'),
        );

        self::assertInstanceOf(Role::class, $result);

        self::assertSame('User', $result->getName());
    }

    public function testGetByIdThrowsNotFoundException() : void {
        $this->loadSchema('roles');

        $repository = new DbalRoleRepository($this->connection);

        $this->expectException(NotFoundException::class);

        $repository->getById(
            new RoleId('550e8400-e29b-41d4-a716-446655440000'),
        );
    }

    public function testDelete() : void {
        $this->loadSchema('roles');

        $this->seed('roles', [
            [
                'id' => '550e8400-e29b-41d4-a716-446655440000',
                'name' => 'User',
                'description' => 'Regular user',
                'admin_level' => 0,
            ],
        ]);

        $repository = new DbalRoleRepository($this->connection);

        $repository->delete(new RoleId('550e8400-e29b-41d4-a716-446655440000'));
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM roles WHERE id = :id',
            ['id' => '550e8400-e29b-41d4-a716-446655440000'],
        );
        self::assertFalse($row);
    }

    public function testSaveThrowsRoleAlreadyExistsException() : void {
        $this->seed('roles', [
            [
                'id' => '550e8400-e29b-41d4-a716-446655440000',
                'name' => 'User',
                'description' => 'Regular user',
                'admin_level' => 0,
            ],
        ]);

        $role = new Role(
            new RoleId('660e8400-e29b-41d4-a716-446655440000'),
            'User',
            'Another user role',
            1,
            new DateTimeValue('2026-01-01 10:00:00'),
            null,
        );

        $this->expectException(RoleAlreadyExistsException::class);

        $this->repository->save($role);
    }

    public function testSavePermissions() : void {
        $role = $this->createRole();

        $this->repository->save($role);

        $permissions = [
            Permission::USER_READ->value,
            Permission::USER_CREATE->value,
            Permission::ROLE_READ->value,
        ];

        $this->repository->savePermissions(
            $role->getId(),
            $permissions,
        );

        $rows = $this->connection->fetchFirstColumn(
            'SELECT permission FROM role_permissions WHERE role_id = ? ORDER BY permission',
            [$role->getId()->toString()],
        );

        self::assertEqualsCanonicalizing(
            $permissions,
            $rows,
        );
    }

    public function testSavePermissionsWithEmptyArray() : void {
        $role = $this->createRole();

        $this->repository->save($role);

        $this->repository->savePermissions(
            $role->getId(),
            [],
        );

        $count = $this->connection->fetchOne(
            'SELECT COUNT(*) FROM role_permissions WHERE role_id = ?',
            [$role->getId()->toString()],
        );

        self::assertSame(0, (int)$count);
    }

    public function testSavePermissionsForDifferentRoles() : void {
        $role1 = $this->createRole();

        $role2 = new Role(
            new RoleId('660e8400-e29b-41d4-a716-446655440000'),
            'Administrator',
            'Administrator role',
            50,
            new DateTimeValue('2026-01-01 10:00:00'),
            null,
        );

        $this->repository->save($role1);
        $this->repository->save($role2);

        $this->repository->savePermissions(
            $role1->getId(),
            [Permission::USER_READ->value],
        );

        $this->repository->savePermissions(
            $role2->getId(),
            [Permission::ROLE_CREATE->value],
        );

        $role1Permissions = $this->connection->fetchFirstColumn(
            'SELECT permission FROM role_permissions WHERE role_id = ?',
            [$role1->getId()->toString()],
        );

        $role2Permissions = $this->connection->fetchFirstColumn(
            'SELECT permission FROM role_permissions WHERE role_id = ?',
            [$role2->getId()->toString()],
        );

        self::assertSame(
            [Permission::USER_READ->value],
            $role1Permissions,
        );
        self::assertSame(
            [Permission::ROLE_CREATE->value],
            $role2Permissions,
        );
    }

    public function testGetPermissionsReturnsRolePermissions() : void {
        $role = $this->createRole();

        $this->repository->save($role);

        $permissions = [
            Permission::USER_READ->value,
            Permission::USER_CREATE->value,
            Permission::ROLE_READ->value,
        ];

        $this->repository->savePermissions(
            $role->getId(),
            $permissions,
        );

        $result = $this->repository->getPermissions($role->getId());

        self::assertSame(
            [
                Permission::ROLE_READ->value,
                Permission::USER_CREATE->value,
                Permission::USER_READ->value,
            ],
            $result,
        );
    }

    public function testGetPermissionsReturnsEmptyArrayWhenRoleHasNone() : void {
        $role = $this->createRole();

        $this->repository->save($role);

        $result = $this->repository->getPermissions($role->getId());

        self::assertSame([], $result);
    }

    public function testGetPermissionsReturnsOnlySpecifiedRolePermissions() : void {
        $role1 = $this->createRole();

        $role2 = new Role(
            new RoleId('660e8400-e29b-41d4-a716-446655440000'),
            'Administrator',
            'Administrator role',
            50,
            new DateTimeValue('2026-01-01 10:00:00'),
            null,
        );

        $this->repository->save($role1);
        $this->repository->save($role2);

        $this->repository->savePermissions(
            $role1->getId(),
            [Permission::USER_READ->value, Permission::ROLE_READ->value,
            ],
        );

        $this->repository->savePermissions(
            $role2->getId(),
            [Permission::ROLE_CREATE->value, ],
        );

        $result = $this->repository->getPermissions($role1->getId());

        self::assertSame(
            [Permission::ROLE_READ->value, Permission::USER_READ->value, ],
            $result,
        );
    }

    public function testDeletePermissionsRemovesAllRolePermissions() : void {
        $role = $this->createRole();

        $this->repository->save($role);

        $this->repository->savePermissions(
            $role->getId(),
            [
                Permission::USER_READ->value,
                Permission::USER_CREATE->value,
                Permission::ROLE_READ->value,
            ],
        );

        $this->repository->deletePermissions($role->getId());

        $result = $this->repository->getPermissions($role->getId());

        self::assertSame([], $result);
    }

    public function testDeletePermissionsDoesNotAffectOtherRoles() : void {
        $role1 = $this->createRole();

        $role2 = new Role(
            new RoleId('660e8400-e29b-41d4-a716-446655440000'),
            'Administrator',
            'Administrator role',
            50,
            new DateTimeValue('2026-01-01 10:00:00'),
            null,
        );

        $this->repository->save($role1);
        $this->repository->save($role2);

        $this->repository->savePermissions(
            $role1->getId(),
            [
                Permission::USER_READ->value,
                Permission::USER_CREATE->value,
            ],
        );

        $this->repository->savePermissions(
            $role2->getId(),
            [
                Permission::ROLE_READ->value,
                Permission::ROLE_UPDATE->value,
            ],
        );

        $this->repository->deletePermissions($role1->getId());

        self::assertSame(
            [],
            $this->repository->getPermissions($role1->getId()),
        );

        self::assertSame(
            [
                Permission::ROLE_READ->value,
                Permission::ROLE_UPDATE->value,
            ],
            $this->repository->getPermissions($role2->getId()),
        );
    }

    public function testDeletePermissionsWhenRoleHasNoPermissions() : void {
        $role = $this->createRole();

        $this->repository->save($role);

        $this->repository->deletePermissions($role->getId());

        $result = $this->repository->getPermissions($role->getId());

        self::assertSame([], $result);
    }

    public function testReplaceRolePermissions() : void {
        $role = $this->createRole();

        $this->repository->save($role);

        $this->repository->savePermissions(
            $role->getId(),
            [
                Permission::USER_READ->value,
                Permission::USER_CREATE->value,
            ],
        );

        $this->repository->deletePermissions($role->getId());

        $this->repository->savePermissions(
            $role->getId(),
            [
                Permission::ROLE_READ->value,
                Permission::ROLE_UPDATE->value,
            ],
        );

        $result = $this->repository->getPermissions($role->getId());

        self::assertSame(
            [
                Permission::ROLE_READ->value,
                Permission::ROLE_UPDATE->value,
            ],
            $result,
        );
    }

    public function testReplaceRolePermissionsWithEmptyArray() : void {
        $role = $this->createRole();

        $this->repository->save($role);

        $this->repository->savePermissions(
            $role->getId(),
            [
                Permission::USER_READ->value,
                Permission::ROLE_READ->value,
            ],
        );

        $this->repository->deletePermissions($role->getId());

        $this->repository->savePermissions(
            $role->getId(),
            [],
        );

        self::assertSame(
            [],
            $this->repository->getPermissions($role->getId()),
        );
    }
}
