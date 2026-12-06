<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Handlers\UserRole;

use App\Application\Clients\GroupService\GroupServiceClient;
use App\Application\Commands\UserRole\UserRoleCommand;
use App\Application\Handlers\UserRole\DeleteUserRoleHandler;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Entities\UserRole;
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

        $userRepository = $this->createMock(UserRepository::class);
        $roleRepository = $this->createMock(RoleRepository::class);
        $groupServiceClient = $this->createMock(GroupServiceClient::class);

        $handler = new DeleteUserRoleHandler(
            $repository,
            $userRepository,
            $roleRepository,
            $groupServiceClient,
        );

        $handler->handle($command);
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

        $handler->handle($command);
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

        $this->expectException(
            GroupServiceUnavailableException::class,
        );

        $handler->handle($command);
    }

    public function testDeleteAllWithNoRoles() : void {
        $userId = new UserId(
            '550e8400-e29b-41d4-a716-446655440000',
        );

        $repository = $this->createMock(
            UserRoleRepository::class,
        );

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

        $handler->deleteAll($userId);
    }

    public function testDeleteAllDeletesAllRoles() : void {
        $userId = new UserId(
            '550e8400-e29b-41d4-a716-446655440000',
        );

        $role1 = new Role(
            new RoleId(
                '660e8400-e29b-41d4-a716-446655440000',
            ),
            'Leader',
            'Leader',
            10,
            new DateTimeValue('now'),
            null,
        );

        $role2 = new Role(
            new RoleId(
                '660e8400-e29b-41d4-a716-446655440001',
            ),
            'User',
            'User',
            1,
            new DateTimeValue('now'),
            null,
        );

        $repository = $this->createMock(
            UserRoleRepository::class,
        );

        $repository
            ->expects($this->once())
            ->method('getRoles')
            ->with($userId)
            ->willReturn([
                $role1,
                $role2,
            ]);

        $repository
            ->expects($this->exactly(2))
            ->method('delete');

        $handler = new DeleteUserRoleHandler(
            $repository,
            $this->createMock(UserRepository::class),
            $this->createMock(RoleRepository::class),
            $this->createMock(GroupServiceClient::class),
        );

        $handler->deleteAll($userId);
    }
}
