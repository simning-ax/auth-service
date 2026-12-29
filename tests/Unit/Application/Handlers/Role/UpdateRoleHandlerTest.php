<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Handlers\Role;

use App\Application\Commands\Role\UpdateRoleCommand;
use App\Application\Handlers\Role\UpdateRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\Role\RoleDTO;
use App\Domain\Entities\Role;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\RoleAlreadyExistsException;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use App\Infrastructure\Database\DbalRoleRepository;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class UpdateRoleHandlerTest extends TestCase {
    /**
     * @param string[] $permissions
     */
    private function createCommand(
        int $adminLevel,
        array $permissions = [],
    ) : UpdateRoleCommand {
        return UpdateRoleCommand::fromRequest([
            'id' => '550e8400-e29b-41d4-a716-446655440000',
            'name' => 'Test role',
            'description' => 'Test Role',
            'adminLevel' => $adminLevel,
            'createdAt' => '2026-01-01 10:00:00',
            'permissions' => $permissions,
        ]);
    }

    private function createRole(int $adminLevel) : Role {
        return Role::fromDBRow([
            'id' => '550e8400-e29b-41d4-a716-446655440000',
            'name' => 'Test role',
            'description' => 'Test Role',
            'admin_level' => (string)$adminLevel,
            'created_at' => '2026-01-01 10:00:00',
        ]);
    }

    private function createCurrentUser(int $maxAdminLevel) : CurrentUser {
        return new CurrentUser(
            new UserId('660e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::ROLE_UPDATE->value],
            $maxAdminLevel,
        );
    }

    public function testHandleUpdateRoleSuccessfully() : void {
        $repository = $this->createMock(DbalRoleRepository::class);

        $permissions = [
            Permission::USER_READ->value,
            Permission::ROLE_READ->value,
        ];

        $command = $this->createCommand(20, $permissions);
        $role = $this->createRole(10);

        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->expects(self::once())
            ->method('getById')
            ->with($command->id)
            ->willReturn($role);

        $repository
            ->expects(self::once())
            ->method('save')
            ->with(
                self::callback(
                    static fn (Role $role) : bool =>
                        $role->getName() === 'Test role'
                        && $role->getDescription() === 'Test Role'
                        && $role->getAdminLevel() === 20,
                ),
            );

        $repository
            ->expects(self::once())
            ->method('deletePermissions')
            ->with($role->getId());

        $repository
            ->expects(self::once())
            ->method('savePermissions')
            ->with(
                $role->getId(),
                $permissions,
            );

        $repository
            ->expects(self::once())
            ->method('commit');

        $repository
            ->expects(self::never())
            ->method('rollBack');

        $handler = new UpdateRoleHandler($repository);

        $result = $handler->handle(
            $command,
            $this->createCurrentUser(50),
        );

        self::assertInstanceOf(RoleDTO::class, $result);

        $json = $result->jsonSerialize();

        self::assertSame('Test role', $json['name']);
        self::assertSame('Test Role', $json['description']);
        self::assertSame(20, $json['adminLevel']);
        self::assertSame($permissions, $json['permissions']);
    }

    public function testAllowsUpdatingRoleToSameAdminLevel() : void {
        $repository = $this->createMock(DbalRoleRepository::class);

        $repository
            ->method('getById')
            ->willReturn($this->createRole(10));

        $repository
            ->expects(self::once())
            ->method('save')
            ->with(
                self::callback(
                    static fn (Role $role) : bool =>
                        $role->getAdminLevel() === 50,
                ),
            );

        $handler = new UpdateRoleHandler($repository);

        $result = $handler->handle(
            $this->createCommand(50),
            $this->createCurrentUser(50),
        );

        self::assertSame(50, $result->jsonSerialize()['adminLevel']);
    }

    public function testAllowsLoweringRoleFromSameAdminLevel() : void {
        $repository = $this->createMock(DbalRoleRepository::class);

        $repository
            ->method('getById')
            ->willReturn($this->createRole(50));

        $repository
            ->expects(self::once())
            ->method('save')
            ->with(
                self::callback(
                    static fn (Role $role) : bool =>
                        $role->getAdminLevel() === 10,
                ),
            );

        $handler = new UpdateRoleHandler($repository);

        $handler->handle(
            $this->createCommand(10),
            $this->createCurrentUser(50),
        );
    }

    public function testThrowsForbiddenWhenExistingRoleLevelIsTooHigh() : void {
        $repository = $this->createMock(DbalRoleRepository::class);

        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->expects(self::once())
            ->method('getById')
            ->willReturn($this->createRole(100));

        $repository
            ->expects(self::never())
            ->method('save');

        $repository
            ->expects(self::never())
            ->method('deletePermissions');

        $repository
            ->expects(self::never())
            ->method('savePermissions');

        $repository
            ->expects(self::never())
            ->method('commit');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $handler = new UpdateRoleHandler($repository);

        $this->expectException(ForbiddenException::class);

        $handler->handle(
            $this->createCommand(10),
            $this->createCurrentUser(50),
        );
    }

    public function testAllowsRaisingRoleAboveOwnAdminLevel() : void {
        $repository = $this->createMock(DbalRoleRepository::class);

        $repository
            ->method('getById')
            ->willReturn($this->createRole(10));

        $repository
            ->expects(self::once())
            ->method('save')
            ->with(
                self::callback(
                    static fn (Role $role) : bool =>
                        $role->getAdminLevel() === 100,
                ),
            );

        $handler = new UpdateRoleHandler($repository);

        $result = $handler->handle(
            $this->createCommand(100),
            $this->createCurrentUser(50),
        );

        self::assertSame(100, $result->jsonSerialize()['adminLevel']);
    }

    public function testHandleThrowsExceptionIfRoleNameExists() : void {
        $repository = $this->createMock(DbalRoleRepository::class);

        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->expects(self::once())
            ->method('getById')
            ->willReturn($this->createRole(10));

        $repository
            ->expects(self::once())
            ->method('save')
            ->willThrowException(
                new RoleAlreadyExistsException('Test role'),
            );

        $repository
            ->expects(self::never())
            ->method('deletePermissions');

        $repository
            ->expects(self::never())
            ->method('savePermissions');

        $repository
            ->expects(self::never())
            ->method('commit');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $handler = new UpdateRoleHandler($repository);

        $this->expectException(RoleAlreadyExistsException::class);

        $handler->handle(
            $this->createCommand(10),
            $this->createCurrentUser(50),
        );
    }

    public function testHandleRollsBackOnSaveError() : void {
        $repository = $this->createMock(DbalRoleRepository::class);

        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->method('getById')
            ->willReturn($this->createRole(10));

        $repository
            ->expects(self::once())
            ->method('save')
            ->willThrowException(
                new RuntimeException('DB error'),
            );

        $repository
            ->expects(self::never())
            ->method('deletePermissions');

        $repository
            ->expects(self::never())
            ->method('savePermissions');

        $repository
            ->expects(self::never())
            ->method('commit');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $handler = new UpdateRoleHandler($repository);

        $this->expectException(RuntimeException::class);

        $handler->handle(
            $this->createCommand(20),
            $this->createCurrentUser(50),
        );
    }

    public function testHandleRollsBackWhenDeletingPermissionsFails() : void {
        $repository = $this->createMock(DbalRoleRepository::class);

        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->method('getById')
            ->willReturn($this->createRole(10));

        $repository
            ->expects(self::once())
            ->method('save');

        $repository
            ->expects(self::once())
            ->method('deletePermissions')
            ->willThrowException(
                new RuntimeException('Failed to delete permissions'),
            );

        $repository
            ->expects(self::never())
            ->method('savePermissions');

        $repository
            ->expects(self::never())
            ->method('commit');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $handler = new UpdateRoleHandler($repository);

        $this->expectException(RuntimeException::class);

        $handler->handle(
            $this->createCommand(20),
            $this->createCurrentUser(50),
        );
    }

    public function testHandleRollsBackWhenSavingPermissionsFails() : void {
        $repository = $this->createMock(DbalRoleRepository::class);

        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->method('getById')
            ->willReturn($this->createRole(10));

        $repository
            ->expects(self::once())
            ->method('save');

        $repository
            ->expects(self::once())
            ->method('deletePermissions');

        $repository
            ->expects(self::once())
            ->method('savePermissions')
            ->willThrowException(
                new RuntimeException('Failed to save permissions'),
            );

        $repository
            ->expects(self::never())
            ->method('commit');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $handler = new UpdateRoleHandler($repository);

        $this->expectException(RuntimeException::class);

        $handler->handle(
            $this->createCommand(20, [
                Permission::USER_READ->value,
            ]),
            $this->createCurrentUser(50),
        );
    }

    public function testHandleReplacesPermissionsWithEmptyArray() : void {
        $repository = $this->createMock(DbalRoleRepository::class);

        $repository
            ->method('getById')
            ->willReturn($this->createRole(10));

        $repository
            ->expects(self::once())
            ->method('save');

        $repository
            ->expects(self::once())
            ->method('deletePermissions');

        $repository
            ->expects(self::once())
            ->method('savePermissions')
            ->with(
                self::isInstanceOf(RoleId::class),
                [],
            );

        $repository
            ->expects(self::once())
            ->method('commit');

        $handler = new UpdateRoleHandler($repository);

        $result = $handler->handle(
            $this->createCommand(20, []),
            $this->createCurrentUser(50),
        );

        self::assertSame([], $result->jsonSerialize()['permissions']);
    }
}
