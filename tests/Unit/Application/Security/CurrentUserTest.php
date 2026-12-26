<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Security;

use App\Application\Security\CurrentUser;
use App\Domain\Enums\Permission;
use App\Domain\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

class CurrentUserTest extends TestCase {
    public function testConstructorAndGetters() : void {
        $userId = new UserId('550e8400-e29b-41d4-a716-446655440000', );

        $currentUser = new CurrentUser(
            $userId,
            ['Admin', 'Leader'],
            [Permission::USER_READ->value, Permission::USER_CREATE->value, ],
            100,
        );

        self::assertSame($userId, $currentUser->getUserId());
        self::assertSame(['Admin', 'Leader'], $currentUser->getRoles());
        self::assertSame([Permission::USER_READ, Permission::USER_CREATE, ], $currentUser->getPermissions());
        self::assertSame(100, $currentUser->getMaxAdminLevel());
    }

    public function testHasRoleReturnsTrueForExistingRole() : void {
        $currentUser = $this->createCurrentUser();

        self::assertTrue($currentUser->hasRole('Admin'));
    }

    private function createCurrentUser() : CurrentUser {
        return new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000', ),
            ['Admin', 'Leader'],
            [Permission::USER_READ->value, Permission::USER_CREATE->value, ],
            50,
        );
    }

    public function testHasRoleReturnsFalseForMissingRole() : void {
        $currentUser = $this->createCurrentUser();

        self::assertFalse($currentUser->hasRole('Trainer'));
    }

    public function testHasPermissionReturnsTrueForExistingPermission() : void {
        $currentUser = $this->createCurrentUser();

        self::assertTrue($currentUser->hasPermission(Permission::USER_READ));
    }

    public function testHasPermissionReturnsFalseForMissingPermission() : void {
        $currentUser = $this->createCurrentUser();

        self::assertFalse($currentUser->hasPermission(Permission::USER_DELETE));
    }

    public function testFiltersInvalidPermissions() : void {
        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000', ),
            [],
            [Permission::USER_READ->value, 'invalid.permission', Permission::USER_CREATE->value, ],
            0,
        );

        self::assertSame([Permission::USER_READ, Permission::USER_CREATE, ], $currentUser->getPermissions());
    }

    public function testAllowsEmptyRolesAndPermissions() : void {
        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000', ),
            [],
            [],
            0,
        );

        self::assertSame([], $currentUser->getRoles());
        self::assertSame([], $currentUser->getPermissions());
        self::assertSame(0, $currentUser->getMaxAdminLevel());
    }

    public function testCanManageRoleWithLowerAdminLevel() : void {
        $currentUser = $this->createCurrentUser();

        self::assertTrue($currentUser->canManageRole(10));
    }

    public function testCanManageRoleWithSameAdminLevel() : void {
        $currentUser = $this->createCurrentUser();

        self::assertTrue($currentUser->canManageRole(50));
    }

    public function testCannotManageRoleWithHigherAdminLevel() : void {
        $currentUser = $this->createCurrentUser();

        self::assertFalse($currentUser->canManageRole(100));
    }

    public function testCanManageOtherUsersRole() : void {
        $currentUser = $this->createCurrentUser();

        $targetUserId = new UserId('660e8400-e29b-41d4-a716-446655440000', );

        self::assertTrue($currentUser->canManageRole(50, $targetUserId));
    }

    public function testCannotManageOwnRoleBelowAdminLevel100() : void {
        $currentUser = $this->createCurrentUser();

        self::assertFalse($currentUser->canManageRole(10, $currentUser->getUserId()));
    }

    public function testCanManageOwnRoleAtAdminLevel100() : void {
        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            ['Admin'],
            [Permission::USER_ROLE_CREATE->value],
            100,
        );

        self::assertTrue($currentUser->canManageRole(100, $currentUser->getUserId()));
    }

    public function testCannotManageRoleAboveAdminLevel100() : void {
        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            ['Admin'],
            [Permission::USER_ROLE_CREATE->value],
            100,
        );

        $targetUserId = new UserId('660e8400-e29b-41d4-a716-446655440000', );

        self::assertFalse($currentUser->canManageRole(101, $targetUserId));
    }
}
