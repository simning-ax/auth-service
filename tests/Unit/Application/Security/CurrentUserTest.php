<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Security;

use App\Application\Security\CurrentUser;
use App\Domain\Enums\Permission;
use App\Domain\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

class CurrentUserTest extends TestCase {
    public function testStoresUserIdentityAndPermissions() : void {
        $userId = new UserId('550e8400-e29b-41d4-a716-446655440000', );

        $currentUser = new CurrentUser($userId, ['Admin', 'Leader'], ['users.read', 'users.create'], );

        self::assertSame($userId, $currentUser->getUserId());

        self::assertSame(['Admin', 'Leader'], $currentUser->getRoles());

        self::assertEquals([Permission::USER_READ, Permission::USER_CREATE], $currentUser->getPermissions());
    }

    public function testHasRoleReturnsTrueForAssignedRole() : void {
        $currentUser = $this->createCurrentUser();

        self::assertTrue($currentUser->hasRole('Admin'));
    }

    public function testHasRoleReturnsFalseForMissingRole() : void {
        $currentUser = $this->createCurrentUser();

        self::assertFalse($currentUser->hasRole('Guest'));
    }

    public function testHasPermissionReturnsTrueForAssignedPermission() : void {
        $currentUser = $this->createCurrentUser();

        self::assertTrue($currentUser->hasPermission(Permission::USER_READ));
    }

    public function testHasPermissionReturnsFalseForMissingPermission() : void {
        $currentUser = $this->createCurrentUser();

        self::assertFalse($currentUser->hasPermission(Permission::USER_DELETE));
    }

    public function testAllowsEmptyRolesAndPermissions() : void {
        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000', ),
            [],
            [],
        );

        self::assertSame([], $currentUser->getRoles());

        self::assertSame([], $currentUser->getPermissions());
    }

    private function createCurrentUser() : CurrentUser {
        return new CurrentUser(
            new UserId(
                '550e8400-e29b-41d4-a716-446655440000',
            ),
            ['Admin', 'Leader'],
            ['users.read', 'users.create'],
        );
    }
}
