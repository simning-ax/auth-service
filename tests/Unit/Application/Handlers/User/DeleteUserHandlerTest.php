<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Handlers\User;

use App\Application\Handlers\User\DeleteUserHandler;
use App\Application\Handlers\UserRole\DeleteUserRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\Enums\Permission;
use App\Domain\Exception\NotFoundException;
use App\Domain\ValueObjects\UserId;
use App\Infrastructure\Database\DbalUserRepository;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DeleteUserHandlerTest extends TestCase {
    public function testHandleCallsSoftDelete() : void {
        $userId = new UserId(
            '550e8400-e29b-41d4-a716-446655440000',
        );

        $currentUser = $this->createCurrentUser();

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->once())
            ->method('softDelete')
            ->with($userId);

        $repository
            ->expects($this->once())
            ->method('commit');

        $repository
            ->expects($this->never())
            ->method('rollBack');

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects($this->once())
            ->method('deleteAll')
            ->with($userId, $currentUser);

        $handler = new DeleteUserHandler($repository, $deleteUserRoleHandler);

        $handler->softDelete($userId, $currentUser);
    }

    private function createCurrentUser() : CurrentUser {
        return new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440002'),
            [],
            [
                Permission::USER_DELETE->value,
                Permission::USER_DELETE_PERMANENT->value,
            ],
            50,
        );
    }

    public function testHandleThrowsNotFound() : void {
        $userId = new UserId(
            '550e8400-e29b-41d4-a716-446655440000',
        );

        $currentUser = $this->createCurrentUser();

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->once())
            ->method('rollBack');

        $repository
            ->expects($this->never())
            ->method('commit');

        $repository
            ->expects($this->once())
            ->method('softDelete')
            ->willThrowException(new NotFoundException('User not found'));

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects($this->once())
            ->method('deleteAll')
            ->with($userId, $currentUser);

        $handler = new DeleteUserHandler($repository, $deleteUserRoleHandler);

        $this->expectException(NotFoundException::class);

        $handler->softDelete($userId, $currentUser);
    }

    public function testHandleCallsRemove() : void {
        $userId = new UserId(
            '550e8400-e29b-41d4-a716-446655440000',
        );

        $currentUser = $this->createCurrentUser();

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->once())
            ->method('remove')
            ->with($userId);

        $repository
            ->expects($this->once())
            ->method('commit');

        $repository
            ->expects($this->never())
            ->method('rollBack');

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects($this->once())
            ->method('deleteAll')
            ->with($userId, $currentUser);

        $handler = new DeleteUserHandler($repository, $deleteUserRoleHandler);

        $handler->removeUser($userId, $currentUser);
    }

    public function testRemoveThrowsNotFound() : void {
        $userId = new UserId(
            '550e8400-e29b-41d4-a716-446655440000',
        );

        $currentUser = $this->createCurrentUser();

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->once())
            ->method('remove')
            ->with($userId)
            ->willThrowException(new NotFoundException('User not found'));

        $repository
            ->expects($this->once())
            ->method('rollBack');

        $repository
            ->expects($this->never())
            ->method('commit');

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects($this->once())
            ->method('deleteAll')
            ->with($userId, $currentUser);

        $handler = new DeleteUserHandler($repository, $deleteUserRoleHandler);

        $this->expectException(NotFoundException::class);

        $handler->removeUser($userId, $currentUser);
    }

    public function testSoftDeleteRollsBackWhenRoleDeletionFails() : void {
        $userId = new UserId(
            '550e8400-e29b-41d4-a716-446655440000',
        );

        $currentUser = $this->createCurrentUser();

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->never())
            ->method('softDelete');

        $repository
            ->expects($this->never())
            ->method('commit');

        $repository
            ->expects($this->once())
            ->method('rollBack');

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects($this->once())
            ->method('deleteAll')
            ->with($userId, $currentUser)
            ->willThrowException(
                new RuntimeException('Role deletion failed'),
            );

        $handler = new DeleteUserHandler($repository, $deleteUserRoleHandler);

        $this->expectException(RuntimeException::class);

        $handler->softDelete($userId, $currentUser);
    }

    public function testRemoveRollsBackWhenRoleDeletionFails() : void {
        $userId = new UserId(
            '550e8400-e29b-41d4-a716-446655440000',
        );

        $currentUser = $this->createCurrentUser();

        $repository = $this->createMock(DbalUserRepository::class);

        $repository
            ->expects($this->once())
            ->method('beginTransaction');

        $repository
            ->expects($this->never())
            ->method('remove');

        $repository
            ->expects($this->never())
            ->method('commit');

        $repository
            ->expects($this->once())
            ->method('rollBack');

        $deleteUserRoleHandler = $this->createMock(DeleteUserRoleHandler::class);

        $deleteUserRoleHandler
            ->expects($this->once())
            ->method('deleteAll')
            ->with($userId, $currentUser)
            ->willThrowException(
                new RuntimeException('Role deletion failed'),
            );

        $handler = new DeleteUserHandler($repository, $deleteUserRoleHandler);

        $this->expectException(RuntimeException::class);

        $handler->removeUser($userId, $currentUser);
    }
}
