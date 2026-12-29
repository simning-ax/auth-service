<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Handlers\Role;

use App\Application\Handlers\Role\DeleteRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\Entities\Role;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Repositories\RoleRepository;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

final class DeleteRoleHandlerTest extends TestCase {
    public function testHandleCallsDelete() : void {
        $roleId = new RoleId('550e8400-e29b-41d4-a716-446655440000', );

        $role = $this->createRole($roleId, 'Trainer', 10);

        $repository = $this->createMock(RoleRepository::class);

        $repository
            ->expects($this->once())
            ->method('getById')
            ->with($roleId)
            ->willReturn($role);

        $repository
            ->expects($this->once())
            ->method('delete')
            ->with($roleId);

        $currentUser = $this->createCurrentUser(50);

        $handler = new DeleteRoleHandler($repository);

        $handler->handle($roleId, $currentUser);
    }

    private function createRole(RoleId $roleId, string $name, int $adminLevel) : Role {
        return new Role(
            $roleId,
            $name,
            $name . ' role',
            $adminLevel,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );
    }

    private function createCurrentUser(int $maxAdminLevel) : CurrentUser {
        return new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000', ),
            [],
            [Permission::ROLE_DELETE->value],
            $maxAdminLevel,
        );
    }

    public function testAllowsDeletingRoleWithLowerAdminLevel() : void {
        $roleId = new RoleId('660e8400-e29b-41d4-a716-446655440000', );

        $role = $this->createRole($roleId, 'Trainer', 10);

        $repository = $this->createMock(RoleRepository::class);

        $repository
            ->expects($this->once())
            ->method('getById')
            ->with($roleId)
            ->willReturn($role);

        $repository
            ->expects($this->once())
            ->method('delete')
            ->with($roleId);

        $currentUser = $this->createCurrentUser(50);

        $handler = new DeleteRoleHandler($repository);

        $handler->handle($roleId, $currentUser);
    }

    public function testAllowsDeletingRoleWithSameAdminLevel() : void {
        $roleId = new RoleId('660e8400-e29b-41d4-a716-446655440001', );

        $role = $this->createRole($roleId, 'Leader', 50);

        $repository = $this->createMock(RoleRepository::class);

        $repository
            ->expects($this->once())
            ->method('getById')
            ->with($roleId)
            ->willReturn($role);

        $repository
            ->expects($this->once())
            ->method('delete')
            ->with($roleId);

        $currentUser = $this->createCurrentUser(50);

        $handler = new DeleteRoleHandler($repository);

        $handler->handle($roleId, $currentUser);
    }

    public function testThrowsForbiddenWhenRoleLevelIsTooHigh() : void {
        $roleId = new RoleId('660e8400-e29b-41d4-a716-446655440002', );

        $role = $this->createRole($roleId, 'Admin', 100);

        $repository = $this->createMock(RoleRepository::class);

        $repository
            ->expects($this->once())
            ->method('getById')
            ->with($roleId)
            ->willReturn($role);

        $repository
            ->expects($this->never())
            ->method('delete');

        $currentUser = $this->createCurrentUser(50);

        $handler = new DeleteRoleHandler($repository);

        $this->expectException(ForbiddenException::class);

        $handler->handle($roleId, $currentUser);
    }
}
