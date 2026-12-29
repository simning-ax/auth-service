<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Handlers\User;

use App\Application\Commands\User\CreateUserCommand;
use App\Application\Handlers\User\CreateUserHandler;
use App\Application\Handlers\UserRole\SaveUserRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\User\UserDTO;
use App\Domain\Enums\Permission;
use App\Domain\Exception\UserAlreadyExistsException;
use App\Domain\Repositories\UserRoleRepository;
use App\Domain\ValueObjects\UserId;
use App\Infrastructure\Database\DbalUserRepository;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CreateUserHandlerTest extends TestCase {
    public function testHandleCreatesUserSuccessfully() : void {
        $repository = $this->createMock(DbalUserRepository::class);

        $command = CreateUserCommand::fromRequest(
            [
                'email' => 'test@example.com',
                'firstName' => 'User',
                'lastName' => 'Name'],
        );

        $repository->expects(self::once())->method('beginTransaction');
        $repository->expects(self::once())->method('commit');
        $repository->expects(self::never())->method('rollBack');

        $repository
            ->expects(self::once())
            ->method('existsByEmail')
            ->with('test@example.com')
            ->willReturn(false);

        $repository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(function ($user) {
                return $user->getEmail()->toString() === 'test@example.com';
            }));

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);
        $saveUserRoleHandler
            ->expects(self::once())
            ->method('saveAll')
            ->with(self::isInstanceOf(UserId::class), self::equalTo([]));

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440002'),
            [],
            [Permission::USER_CREATE->value],
            50,
        );

        $handler = new CreateUserHandler($repository, $saveUserRoleHandler);

        $result = $handler->handle($command, $currentUser);

        self::assertInstanceOf(UserDTO::class, $result);

        $json = $result->jsonSerialize();

        self::assertSame('test@example.com', $json['email']);
        self::assertSame('User', $json['firstName']);
        self::assertSame('Name', $json['lastName']);
    }

    public function testHandleThrowsExceptionIfUserExists() : void {
        $repository = $this->createMock(DbalUserRepository::class);

        $command = CreateUserCommand::fromRequest(
            [
                'email' => 'test@example.com',
                'firstName' => 'User',
                'lastName' => 'Name'],
        );

        $repository->expects(self::once())->method('beginTransaction');
        $repository->expects(self::never())->method('commit');
        $repository->expects(self::once())->method('rollBack');

        $repository
            ->expects(self::once())
            ->method('existsByEmail')
            ->willReturn(true);

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);
        $saveUserRoleHandler
            ->expects(self::never())
            ->method('saveAll');

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440002'),
            [],
            [Permission::USER_CREATE->value],
            50,
        );

        $handler = new CreateUserHandler($repository, $saveUserRoleHandler);

        self::expectException(UserAlreadyExistsException::class);

        $handler->handle($command, $currentUser);
    }

    public function testHandleRollsBackOnSaveError() : void {
        $repository = $this->createMock(DbalUserRepository::class);

        $command = CreateUserCommand::fromRequest(
            [
                'email' => 'test@example.com',
                'firstName' => 'User',
                'lastName' => 'Name'],
        );

        $repository->expects(self::once())->method('beginTransaction');
        $repository->expects(self::never())->method('commit');
        $repository->expects(self::once())->method('rollBack');

        $repository
            ->expects(self::once())
            ->method('existsByEmail')
            ->willReturn(false);

        $repository
            ->expects(self::once())
            ->method('save')
            ->willThrowException(new RuntimeException('DB error'));

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);
        $saveUserRoleHandler
            ->expects(self::never())
            ->method('saveAll');

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440002'),
            [],
            [Permission::USER_CREATE->value],
            50,
        );

        $handler = new CreateUserHandler($repository, $saveUserRoleHandler);

        self::expectException(RuntimeException::class);

        $handler->handle($command, $currentUser);
    }

    public function testHandleRollsBackWhenSavingRolesFails() : void {
        $repository = $this->createMock(DbalUserRepository::class);

        $command = CreateUserCommand::fromRequest([
            'email' => 'test@example.com',
            'firstName' => 'User',
            'lastName' => 'Name',
            'roles' => [
                '660e8400-e29b-41d4-a716-446655440000',
            ],
        ]);

        $repository->expects($this->once())
            ->method('beginTransaction');

        $repository->expects($this->never())
            ->method('commit');

        $repository->expects($this->once())
            ->method('rollBack');

        $repository
            ->expects($this->once())
            ->method('existsByEmail')
            ->willReturn(false);

        $repository
            ->expects($this->once())
            ->method('save');

        $saveUserRoleHandler = $this->createMock(SaveUserRoleHandler::class);

        $saveUserRoleHandler
            ->expects($this->once())
            ->method('saveAll')
            ->willThrowException(
                new RuntimeException('Role error'),
            );

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440002'),
            [],
            [Permission::USER_CREATE->value],
            50,
        );

        $handler = new CreateUserHandler($repository, $saveUserRoleHandler);

        $this->expectException(RuntimeException::class);

        $handler->handle($command, $currentUser);
    }
}
