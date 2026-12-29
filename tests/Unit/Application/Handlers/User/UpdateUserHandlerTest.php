<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Handlers\User;

use App\Application\Commands\User\UpdateUserCommand;
use App\Application\Handlers\User\UpdateUserHandler;
use App\Application\Handlers\UserRole\DeleteUserRoleHandler;
use App\Application\Handlers\UserRole\SaveUserRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\User\UserDTO;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\UserAlreadyExistsException;
use App\Domain\Repositories\UserRoleRepository;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use App\Infrastructure\Database\DbalUserRepository;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class UpdateUserHandlerTest extends TestCase {
    public function testHandleUpdateUserSuccessfully() : void {
        $command = $this->createCommand();
        $user = $this->createUser();

        $currentUser = $this->createCurrentUser(
            userId: '550e8400-e29b-41d4-a716-446655440000',
        );

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->expects(self::once())
            ->method('emailExistsWithOtherUser')
            ->with('test@example.com', '550e8400-e29b-41d4-a716-446655440000')
            ->willReturn(false);

        $repository
            ->expects(self::once())
            ->method('getById')
            ->willReturn($user);

        $repository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(
                static fn (User $user) : bool => $user->getEmail()->toString() === 'test@example.com',
            ));

        $repository
            ->expects(self::once())
            ->method('commit');

        $repository
            ->expects(self::never())
            ->method('rollBack');

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $userRoleRepository
            ->expects(self::once())
            ->method('getRoles')
            ->with($user->getId())
            ->willReturn([]);

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);

        $saveUserRoleHandler
            ->expects(self::once())
            ->method('saveAll')
            ->with(
                $user->getId(),
                [],
                $currentUser,
            );

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects(self::once())
            ->method('deleteAll')
            ->with(
                $user->getId(),
                $currentUser,
                [],
            );

        $handler = new UpdateUserHandler(
            $repository,
            $userRoleRepository,
            $saveUserRoleHandler,
            $deleteUserRoleHandler,
        );

        $result = $handler->handle($command, $currentUser);

        self::assertInstanceOf(UserDTO::class, $result);

        $json = $result->jsonSerialize();

        self::assertSame('test@example.com', $json['email']);
        self::assertSame('User', $json['firstName']);
        self::assertSame('Name', $json['lastName']);
    }

    /**
     * @param string[] $roles
     */
    private function createCommand(array $roles = []) : UpdateUserCommand {
        return UpdateUserCommand::fromRequest([
            'id' => '550e8400-e29b-41d4-a716-446655440000',
            'email' => 'test@example.com',
            'firstName' => 'User',
            'lastName' => 'Name',
            'roles' => $roles,
        ]);
    }

    private function createUser() : User {
        return User::fromDBRow([
            'id' => '550e8400-e29b-41d4-a716-446655440000',
            'email' => 'test@example.com',
            'first_name' => 'User',
            'last_name' => 'Name',
            'created_at' => '2026-01-01 10:00:00',
        ]);
    }

    /**
     * @param Permission[] $permissions
     */
    private function createCurrentUser(
        int $maxAdminLevel = 50,
        array $permissions = [],
        ?string $userId = null,
    ) : CurrentUser {
        return new CurrentUser(
            new UserId($userId ?? '550e8400-e29b-41d4-a716-446655440002'),
            [],
            array_map(
                static fn (Permission $permission) : string => $permission->value,
                $permissions,
            ),
            $maxAdminLevel,
        );
    }

    public function testHandleUpdateUserWithMultipleRolesSuccessfully() : void {
        $roles = [
            '550e8400-e29b-41d4-a716-446655440000',
            '550e8400-e29b-41d4-a716-446655440001',
        ];

        $command = $this->createCommand($roles);
        $user = $this->createUser();

        $currentUser = $this->createCurrentUser(
            permissions: [Permission::USER_ROLE_CREATE],
        );

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->method('emailExistsWithOtherUser')
            ->willReturn(false);

        $repository
            ->method('getById')
            ->willReturn($user);

        $repository
            ->expects(self::once())
            ->method('save');

        $repository
            ->expects(self::once())
            ->method('commit');

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $userRoleRepository
            ->method('getRoles')
            ->willReturn([]);

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);

        $saveUserRoleHandler
            ->expects(self::once())
            ->method('saveAll')
            ->with(
                $user->getId(),
                $roles,
                $currentUser,
            );

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects(self::once())
            ->method('deleteAll')
            ->with(
                $user->getId(),
                $currentUser,
                [],
            );

        $handler = new UpdateUserHandler(
            $repository,
            $userRoleRepository,
            $saveUserRoleHandler,
            $deleteUserRoleHandler,
        );

        $result = $handler->handle($command, $currentUser);

        self::assertInstanceOf(UserDTO::class, $result);

        $json = $result->jsonSerialize();

        self::assertSame('test@example.com', $json['email']);
        self::assertSame('User', $json['firstName']);
        self::assertSame('Name', $json['lastName']);
    }

    public function testHandleThrowsExceptionIfUserExists() : void {
        $command = $this->createCommand();
        $currentUser = $this->createCurrentUser();

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->expects(self::never())
            ->method('commit');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $repository
            ->expects(self::once())
            ->method('emailExistsWithOtherUser')
            ->willReturn(true);

        $repository
            ->expects(self::never())
            ->method('save');

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $userRoleRepository
            ->expects(self::never())
            ->method('getRoles');

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);

        $saveUserRoleHandler
            ->expects(self::never())
            ->method('saveAll');

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects(self::never())
            ->method('deleteAll');

        $handler = new UpdateUserHandler(
            $repository,
            $userRoleRepository,
            $saveUserRoleHandler,
            $deleteUserRoleHandler,
        );

        $this->expectException(UserAlreadyExistsException::class);

        $handler->handle($command, $currentUser);
    }

    public function testHandleRollsBackOnSaveError() : void {
        $command = $this->createCommand();
        $user = $this->createUser();
        $currentUser = $this->createCurrentUser();

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->expects(self::never())
            ->method('commit');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $repository
            ->method('emailExistsWithOtherUser')
            ->willReturn(false);

        $repository
            ->method('getById')
            ->willReturn($user);

        $repository
            ->expects(self::once())
            ->method('save')
            ->willThrowException(new RuntimeException('DB error'));

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $userRoleRepository
            ->expects(self::once())
            ->method('getRoles')
            ->willReturn([]);

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);

        $saveUserRoleHandler
            ->expects(self::never())
            ->method('saveAll');

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects(self::never())
            ->method('deleteAll');

        $handler = new UpdateUserHandler(
            $repository,
            $userRoleRepository,
            $saveUserRoleHandler,
            $deleteUserRoleHandler,
        );

        $this->expectException(RuntimeException::class);

        $handler->handle($command, $currentUser);
    }

    public function testThrowsForbiddenWhenUserLacksRoleCreatePermission() : void {
        $command = $this->createCommand([
            '660e8400-e29b-41d4-a716-446655440000',
        ]);

        $user = $this->createUser();
        $currentUser = $this->createCurrentUser();

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->method('emailExistsWithOtherUser')
            ->willReturn(false);

        $repository
            ->method('getById')
            ->willReturn($user);

        $repository
            ->expects(self::never())
            ->method('save');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $userRoleRepository
            ->method('getRoles')
            ->willReturn([]);

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);

        $saveUserRoleHandler
            ->expects(self::never())
            ->method('saveAll');

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects(self::never())
            ->method('deleteAll');

        $handler = new UpdateUserHandler(
            $repository,
            $userRoleRepository,
            $saveUserRoleHandler,
            $deleteUserRoleHandler,
        );

        $this->expectException(ForbiddenException::class);

        $handler->handle($command, $currentUser);
    }

    public function testThrowsForbiddenWhenUserLacksRoleDeletePermission() : void {
        $command = $this->createCommand();
        $user = $this->createUser();
        $currentUser = $this->createCurrentUser();

        $role = new Role(
            new RoleId('660e8400-e29b-41d4-a716-446655440000'),
            'User',
            'User role',
            10,
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
        );

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->method('emailExistsWithOtherUser')
            ->willReturn(false);

        $repository
            ->method('getById')
            ->willReturn($user);

        $repository
            ->expects(self::never())
            ->method('save');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $userRoleRepository
            ->method('getRoles')
            ->willReturn([$role]);

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);

        $saveUserRoleHandler
            ->expects(self::never())
            ->method('saveAll');

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects(self::never())
            ->method('deleteAll');

        $handler = new UpdateUserHandler(
            $repository,
            $userRoleRepository,
            $saveUserRoleHandler,
            $deleteUserRoleHandler,
        );

        $this->expectException(ForbiddenException::class);

        $handler->handle($command, $currentUser);
    }

    public function testThrowsForbiddenWhenUserChangesOwnRolesBelowAdminLevel100() : void {
        $command = $this->createCommand([
            '660e8400-e29b-41d4-a716-446655440000',
        ]);

        $user = $this->createUser();

        $currentUser = $this->createCurrentUser(
            maxAdminLevel: 50,
            permissions: [Permission::USER_ROLE_CREATE],
            userId: '550e8400-e29b-41d4-a716-446655440000',
        );

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->method('emailExistsWithOtherUser')
            ->willReturn(false);

        $repository
            ->method('getById')
            ->willReturn($user);

        $repository
            ->expects(self::never())
            ->method('save');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $userRoleRepository
            ->method('getRoles')
            ->willReturn([]);

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);

        $saveUserRoleHandler
            ->expects(self::never())
            ->method('saveAll');

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects(self::never())
            ->method('deleteAll');

        $handler = new UpdateUserHandler(
            $repository,
            $userRoleRepository,
            $saveUserRoleHandler,
            $deleteUserRoleHandler,
        );

        $this->expectException(ForbiddenException::class);

        $handler->handle($command, $currentUser);
    }

    public function testAllowsAdminLevel100ToChangeOwnRoles() : void {
        $roles = [
            '660e8400-e29b-41d4-a716-446655440000',
        ];

        $command = $this->createCommand($roles);
        $user = $this->createUser();

        $currentUser = $this->createCurrentUser(
            maxAdminLevel: 100,
            permissions: [Permission::USER_ROLE_CREATE],
            userId: '550e8400-e29b-41d4-a716-446655440000',
        );

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->method('emailExistsWithOtherUser')
            ->willReturn(false);

        $repository
            ->method('getById')
            ->willReturn($user);

        $repository
            ->expects(self::once())
            ->method('save');

        $repository
            ->expects(self::once())
            ->method('commit');

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $userRoleRepository
            ->method('getRoles')
            ->willReturn([]);

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);

        $saveUserRoleHandler
            ->expects(self::once())
            ->method('saveAll')
            ->with(
                $user->getId(),
                $roles,
                $currentUser,
            );

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects(self::once())
            ->method('deleteAll')
            ->with(
                $user->getId(),
                $currentUser,
                [],
            );

        $handler = new UpdateUserHandler(
            $repository,
            $userRoleRepository,
            $saveUserRoleHandler,
            $deleteUserRoleHandler,
        );

        $result = $handler->handle($command, $currentUser);

        self::assertInstanceOf(UserDTO::class, $result);
        self::assertSame($roles, $result->jsonSerialize()['roles']);
    }
}
