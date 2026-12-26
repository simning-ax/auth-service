<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Handlers\UserRole;

use App\Application\Clients\GroupService\GroupServiceClient;
use App\Application\Commands\UserRole\UserRoleCommand;
use App\Application\Handlers\UserRole\DeleteUserRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Entities\UserRole;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\GroupServiceUnavailableException;
use App\Domain\Repositories\RoleRepository;
use App\Domain\Repositories\UserRepository;
use App\Domain\Repositories\UserRoleRepository;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\Email;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use App\Infrastructure\Database\DbalUserRoleRepository;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DeleteUserRoleHandlerTest extends TestCase {
    public function testHandleDelete() : void {
        $command = UserRoleCommand::fromRequest([
            'userId' => '550e8400-e29b-41d4-a716-446655440000',
            'roleId' => '550e8400-e29b-41d4-a716-446655440001',
        ]);
        $userRole = new UserRole(new UserId($command->userId), new RoleId($command->roleId));

        $repository = $this->createMock(DbalUserRoleRepository::class);
        $repository
            ->expects($this->once())
            ->method('delete')
            ->with($userRole);

        $role = new Role(
            new RoleId($command->roleId),
            'User',
            'User role',
            10,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );

        $roleRepository = $this->createMock(RoleRepository::class);
        $roleRepository
            ->method('getById')
            ->willReturn($role);

        $user = new User(
            new UserId($command->userId),
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
            null,
        );

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getById')
            ->willReturn($user);

        $groupServiceClient = $this->createMock(GroupServiceClient::class);

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $groupServiceClient,
        );

        $handler->handle($command, $this->createCurrentUser());
    }

    private function createCurrentUser(
        int $maxAdminLevel = 50,
        string $userId = '550e8400-e29b-41d4-a716-446655440002',
    ) : CurrentUser {
        return new CurrentUser(
            new UserId($userId),
            [],
            [Permission::USER_ROLE_DELETE->value],
            $maxAdminLevel,
        );
    }

    public function testLeaderRoleTriggersGroupServiceDeactivation() : void {
        $command = UserRoleCommand::fromRequest([
            'userId' => '550e8400-e29b-41d4-a716-446655440000',
            'roleId' => '660e8400-e29b-41d4-a716-446655440000',
        ]);

        $repository = $this->createMock(DbalUserRoleRepository::class);
        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->once())
            ->method('commit');

        $repository
            ->expects($this->once())
            ->method('delete');

        $user = new User(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
            null,
        );

        $role = new Role(
            new RoleId('660e8400-e29b-41d4-a716-446655440000'),
            Role::LEADER,
            'Leader role',
            50,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->expects($this->once())
            ->method('getById')
            ->willReturn($user);

        $roleRepository = $this->createMock(RoleRepository::class);
        $roleRepository
            ->expects($this->once())
            ->method('getById')
            ->willReturn($role);

        $groupServiceClient = $this->createMock(GroupServiceClient::class);
        $groupServiceClient
            ->expects($this->once())
            ->method('syncLeader')
            ->with(
                $user->getId(),
                'User',
                'Name',
                false,
            );

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $groupServiceClient,
        );

        $handler->handle($command, $this->createCurrentUser(50));
    }

    public function testRollsBackTransactionWhenGroupServiceFails() : void {
        $command = UserRoleCommand::fromRequest([
            'userId' => '550e8400-e29b-41d4-a716-446655440000',
            'roleId' => '660e8400-e29b-41d4-a716-446655440000',
        ]);

        $repository = $this->createMock(DbalUserRoleRepository::class);
        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->never())
            ->method('commit');

        $repository
            ->expects($this->once())
            ->method('rollBack');

        $repository
            ->expects($this->once())
            ->method('delete');

        $user = new User(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
            null,
        );

        $role = new Role(
            new RoleId('660e8400-e29b-41d4-a716-446655440000'),
            Role::LEADER,
            'Leader role',
            10,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->expects($this->once())
            ->method('getById')
            ->willReturn($user);

        $roleRepository = $this->createMock(RoleRepository::class);
        $roleRepository
            ->expects($this->once())
            ->method('getById')
            ->willReturn($role);

        $groupServiceClient = $this->createMock(GroupServiceClient::class);
        $groupServiceClient
            ->expects($this->once())
            ->method('syncLeader')
            ->willThrowException(
                new GroupServiceUnavailableException(
                    'Group Service unavailable',
                ),
            );

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $groupServiceClient,
        );

        $this->expectException(GroupServiceUnavailableException::class);

        $handler->handle($command, $this->createCurrentUser());
    }

    public function testDeleteAllWithNoRoles() : void {
        $userId = new UserId('550e8400-e29b-41d4-a716-446655440000', );

        $repository = $this->createMock(UserRoleRepository::class);
        $repository
            ->expects($this->once())
            ->method('getRoles')
            ->with($userId)
            ->willReturn([]);

        $userRepository = $this->createMock(UserRepository::class);
        $roleRepository = $this->createMock(RoleRepository::class);
        $groupServiceClient = $this->createMock(GroupServiceClient::class);

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $groupServiceClient,
        );

        $handler->deleteAll($userId, $this->createCurrentUser());
    }

    public function testDeleteAllDeletesAllRoles() : void {
        $userId = new UserId('550e8400-e29b-41d4-a716-446655440000', );

        $role1 = new Role(
            new RoleId('660e8400-e29b-41d4-a716-446655440000', ),
            'Leader',
            'Leader',
            10,
            new DateTimeValue('now'),
            null,
        );

        $role2 = new Role(
            new RoleId('660e8400-e29b-41d4-a716-446655440001', ),
            'User',
            'User',
            1,
            new DateTimeValue('now'),
            null,
        );

        $repository = $this->createMock(UserRoleRepository::class);
        $repository
            ->expects($this->once())
            ->method('getRoles')
            ->with($userId)
            ->willReturn([$role1, $role2, ]);

        $repository
            ->expects($this->exactly(2))
            ->method('delete');

        $user = new User(
            $userId,
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
            null,
        );

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getById')
            ->willReturn($user);

        $roleRepository = $this->createMock(RoleRepository::class);
        $roleRepository
            ->method('getById')
            ->willReturnCallback(
                static function (RoleId $roleId) use ($role1, $role2) : Role {
                    return $roleId->toString() === $role1->getId()->toString()
                        ? $role1
                        : $role2;
                },
            );

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $this->createMock(GroupServiceClient::class),
        );

        $handler->deleteAll($userId, $this->createCurrentUser());
    }

    public function testDeleteAllWithEmptyArrayDoesNotDeleteRoles() : void {
        $userId = new UserId('550e8400-e29b-41d4-a716-446655440000', );

        $repository = $this->createMock(UserRoleRepository::class);
        $repository
            ->expects($this->never())
            ->method('getRoles');

        $repository
            ->expects($this->never())
            ->method('delete');

        $handler = new DeleteUserRoleHandler(
            $repository,
            $this->createMock(UserRepository::class),
            $this->createMock(RoleRepository::class),
            $this->createMock(GroupServiceClient::class),
        );

        $handler->deleteAll($userId, $this->createCurrentUser(), []);
    }

    public function testDeleteAllDeletesOnlySpecifiedRoles() : void {
        $userId = new UserId('550e8400-e29b-41d4-a716-446655440000', );

        $roleId1 = '660e8400-e29b-41d4-a716-446655440000';
        $roleId2 = '660e8400-e29b-41d4-a716-446655440001';

        $user = new User(
            $userId,
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
            null,
        );

        $role = new Role(
            new RoleId($roleId1),
            'User',
            'User role',
            1,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );

        $repository = $this->createMock(UserRoleRepository::class);
        $repository
            ->expects($this->never())
            ->method('getRoles');

        $deletedRoleIds = [];

        $repository
            ->expects($this->exactly(2))
            ->method('delete')
            ->willReturnCallback(
                static function (UserRole $userRole) use (
                    &$deletedRoleIds,
                    $userId,
                ) : void {
                    self::assertSame(
                        $userId->toString(),
                        $userRole->getUserId()->toString(),
                    );

                    $deletedRoleIds[] = $userRole->getRoleId()->toString();
                },
            );

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getById')
            ->willReturn($user);

        $roleRepository = $this->createMock(RoleRepository::class);
        $roleRepository
            ->method('getById')
            ->willReturn($role);

        $groupServiceClient = $this->createMock(GroupServiceClient::class);
        $groupServiceClient
            ->expects($this->never())
            ->method('syncLeader');

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $groupServiceClient,
        );

        $handler->deleteAll(
            $userId,
            $this->createCurrentUser(),
            [$roleId1, $roleId2, ],
        );

        self::assertSame([$roleId1, $roleId2], $deletedRoleIds);
    }

    public function testDeleteAllStopsWhenDeletionFails() : void {
        $userId = new UserId('50e84000-e29b-41d4-a716-446655440000', );

        $roleId1 = '660e8400-e29b-41d4-a716-446655440000';
        $roleId2 = '660e8400-e29b-41d4-a716-446655440001';

        $user = new User(
            $userId,
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
            null,
        );

        $role = new Role(
            new RoleId($roleId1),
            'User',
            'User role',
            1,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );

        $repository = $this->createMock(UserRoleRepository::class);
        $repository
            ->expects($this->once())
            ->method('delete')
            ->willThrowException(new RuntimeException('Database error'));

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getById')
            ->willReturn($user);

        $roleRepository = $this->createMock(RoleRepository::class);
        $roleRepository
            ->method('getById')
            ->willReturn($role);

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $this->createMock(GroupServiceClient::class),
        );

        $this->expectException(RuntimeException::class);

        $handler->deleteAll(
            $userId,
            $this->createCurrentUser(),
            [$roleId1, $roleId2, ],
        );
    }

    public function testThrowsForbiddenExceptionWhenRoleExceedsAdminLevel() : void {
        $command = UserRoleCommand::fromRequest([
            'userId' => '550e8400-e29b-41d4-a716-446655440000',
            'roleId' => '660e8400-e29b-41d4-a716-446655440000',
        ]);

        $role = new Role(
            new RoleId($command->roleId),
            'Administrator',
            'Administrator role',
            100,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );

        $repository = $this->createMock(UserRoleRepository::class);

        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->never())
            ->method('delete');

        $repository
            ->expects($this->never())
            ->method('commit');

        $repository
            ->expects($this->once())
            ->method('rollBack');

        $userRepository = $this->createMock(UserRepository::class);

        $roleRepository = $this->createMock(RoleRepository::class);
        $roleRepository
            ->method('getById')
            ->willReturn($role);

        $groupServiceClient = $this->createMock(GroupServiceClient::class);

        $groupServiceClient
            ->expects($this->never())
            ->method('syncLeader');

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $groupServiceClient,
        );

        $this->expectException(ForbiddenException::class);

        $handler->handle($command, $this->createCurrentUser(50));
    }

    public function testCannotDeleteOwnRoleBelowAdminLevel100() : void {
        $userId = '550e8400-e29b-41d4-a716-446655440000';
        $roleId = '660e8400-e29b-41d4-a716-446655440000';

        $command = UserRoleCommand::fromRequest([
            'userId' => $userId,
            'roleId' => $roleId,
        ]);

        $role = new Role(
            new RoleId($roleId),
            'User',
            'User role',
            10,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );

        $repository = $this->createMock(UserRoleRepository::class);

        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->never())
            ->method('delete');

        $repository
            ->expects($this->never())
            ->method('commit');

        $repository
            ->expects($this->once())
            ->method('rollBack');

        $userRepository = $this->createMock(UserRepository::class);

        $roleRepository = $this->createMock(RoleRepository::class);
        $roleRepository
            ->method('getById')
            ->willReturn($role);

        $groupServiceClient = $this->createMock(GroupServiceClient::class);
        $groupServiceClient
            ->expects($this->never())
            ->method('syncLeader');

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $groupServiceClient,
        );

        $this->expectException(ForbiddenException::class);

        $handler->handle(
            $command,
            $this->createCurrentUser(50, $userId),
        );
    }

    public function testCanDeleteOwnRoleAtAdminLevel100() : void {
        $userId = '550e8400-e29b-41d4-a716-446655440000';
        $roleId = '660e8400-e29b-41d4-a716-446655440000';

        $command = UserRoleCommand::fromRequest([
            'userId' => $userId,
            'roleId' => $roleId,
        ]);

        $user = new User(
            new UserId($userId),
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
            null,
        );

        $role = new Role(
            new RoleId($roleId),
            'Administrator',
            'Administrator role',
            100,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );

        $repository = $this->createMock(UserRoleRepository::class);

        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->once())
            ->method('delete');

        $repository
            ->expects($this->once())
            ->method('commit');

        $repository
            ->expects($this->never())
            ->method('rollBack');

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getById')
            ->willReturn($user);

        $roleRepository = $this->createMock(RoleRepository::class);
        $roleRepository
            ->method('getById')
            ->willReturn($role);

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $this->createMock(GroupServiceClient::class),
        );

        $handler->handle(
            $command,
            $this->createCurrentUser(100, $userId),
        );
    }

    public function testCanDeleteOwnRoleAtLowerLevel() : void {
        $userId = '550e8400-e29b-41d4-a716-446655440000';
        $roleId = '660e8400-e29b-41d4-a716-446655440000';

        $command = UserRoleCommand::fromRequest([
            'userId' => $userId,
            'roleId' => $roleId,
        ]);

        $user = new User(
            new UserId($userId),
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
            null,
        );

        $role = new Role(
            new RoleId($roleId),
            'User',
            'User role',
            10,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );

        $repository = $this->createMock(UserRoleRepository::class);

        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->once())
            ->method('delete');

        $repository
            ->expects($this->once())
            ->method('commit');

        $repository
            ->expects($this->never())
            ->method('rollBack');

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getById')
            ->willReturn($user);

        $roleRepository = $this->createMock(RoleRepository::class);
        $roleRepository
            ->method('getById')
            ->willReturn($role);

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $this->createMock(GroupServiceClient::class),
        );

        $handler->handle(
            $command,
            $this->createCurrentUser(100, $userId),
        );
    }
}
