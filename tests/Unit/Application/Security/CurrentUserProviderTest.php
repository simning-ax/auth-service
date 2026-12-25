<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Security;

use App\Application\Security\CurrentUser;
use App\Application\Security\CurrentUserProvider;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Enums\Permission;
use App\Domain\Repositories\UserRepository;
use App\Domain\Repositories\UserRoleRepository;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\Email;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

class CurrentUserProviderTest extends TestCase {
    public function testCreatesCurrentUserWithoutRoles() : void {
        $user = $this->createUser();

        $userRepository = $this->createMock(UserRepository::class);

        $userRepository
            ->expects($this->once())
            ->method('getById')
            ->with($user->getId())
            ->willReturn($user);

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $userRoleRepository
            ->expects($this->once())
            ->method('getRoles')
            ->with($user->getId())
            ->willReturn([]);

        $provider = new CurrentUserProvider(
            $userRepository,
            $userRoleRepository,
        );

        $currentUser = $provider->createCurrentUser(
            $user->getId(),
            [],
        );

        self::assertInstanceOf(CurrentUser::class, $currentUser);

        self::assertSame($user->getId()->toString(), $currentUser->getUserId()->toString());

        self::assertSame([], $currentUser->getRoles());
        self::assertSame([], $currentUser->getPermissions());
        self::assertSame(0, $currentUser->getMaxAdminLevel());
    }

    private function createUser() : User {
        return new User(
            new UserId('550e8400-e29b-41d4-a716-446655440000', ),
            Email::fromString('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
            null,
        );
    }

    public function testCreatesCurrentUserWithOneRole() : void {
        $user = $this->createUser();

        $role = $this->createRole(
            '660e8400-e29b-41d4-a716-446655440000',
            'Trainer',
            10,
        );

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getById')
            ->willReturn($user);

        $userRoleRepository = $this->createMock(UserRoleRepository::class);
        $userRoleRepository
            ->method('getRoles')
            ->willReturn([$role]);

        $provider = new CurrentUserProvider(
            $userRepository,
            $userRoleRepository,
        );

        $currentUser = $provider->createCurrentUser($user->getId(), []);

        self::assertSame(['Trainer'], $currentUser->getRoles());
        self::assertSame(10, $currentUser->getMaxAdminLevel());
        self::assertTrue($currentUser->hasRole('Trainer'));
        self::assertTrue($currentUser->canManageRole(10));
        self::assertFalse($currentUser->canManageRole(11));
    }

    private function createRole(
        string $id,
        string $name,
        int $adminLevel,
    ) : Role {
        return new Role(
            new RoleId($id),
            $name,
            $name . ' role',
            $adminLevel,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );
    }

    public function testUsesHighestAdminLevelFromMultipleRoles() : void {
        $user = $this->createUser();

        $roles = [
            $this->createRole(
                '660e8400-e29b-41d4-a716-446655440001',
                'Trainer',
                10,
            ),
            $this->createRole(
                '660e8400-e29b-41d4-a716-446655440002',
                'Admin',
                100,
            ),
            $this->createRole(
                '660e8400-e29b-41d4-a716-446655440003',
                'Leader',
                50,
            ),
        ];

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getById')
            ->willReturn($user);

        $userRoleRepository = $this->createMock(UserRoleRepository::class);
        $userRoleRepository
            ->method('getRoles')
            ->willReturn($roles);

        $provider = new CurrentUserProvider($userRepository, $userRoleRepository, );

        $currentUser = $provider->createCurrentUser(
            $user->getId(),
            [],
        );

        self::assertSame(['Trainer', 'Admin', 'Leader'], $currentUser->getRoles());
        self::assertSame(100, $currentUser->getMaxAdminLevel());
        self::assertTrue($currentUser->canManageRole(100));
        self::assertFalse($currentUser->canManageRole(101));
    }

    public function testPreservesPermissionsFromGateway() : void {
        $user = $this->createUser();

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getById')
            ->willReturn($user);

        $userRoleRepository = $this->createMock(UserRoleRepository::class);
        $userRoleRepository
            ->method('getRoles')
            ->willReturn([]);

        $provider = new CurrentUserProvider($userRepository, $userRoleRepository, );

        $currentUser = $provider->createCurrentUser(
            $user->getId(),
            [Permission::USER_READ->value, Permission::USER_CREATE->value, ],
        );

        self::assertTrue($currentUser->hasPermission(Permission::USER_READ));
        self::assertTrue($currentUser->hasPermission(Permission::USER_CREATE));
        self::assertFalse($currentUser->hasPermission(Permission::USER_DELETE));
        self::assertSame(
            [Permission::USER_READ, Permission::USER_CREATE, ],
            $currentUser->getPermissions(),
        );
    }
}
