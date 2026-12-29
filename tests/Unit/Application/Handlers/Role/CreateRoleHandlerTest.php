<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Handlers\Role;

use App\Application\Commands\Role\CreateRoleCommand;
use App\Application\Handlers\Role\CreateRoleHandler;
use App\Domain\DataTransportObjects\Role\RoleDTO;
use App\Domain\Entities\Role;
use App\Domain\Enums\Permission;
use App\Domain\Exception\RoleAlreadyExistsException;
use App\Domain\ValueObjects\RoleId;
use App\Infrastructure\Database\DbalRoleRepository;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CreateRoleHandlerTest extends TestCase {
    /**
     * @param string[] $permissions
     */
    private function createCommand(array $permissions = []) : CreateRoleCommand {
        return CreateRoleCommand::fromRequest([
            'name' => 'Test',
            'description' => 'Test role',
            'adminLevel' => 1,
            'permissions' => $permissions,
        ]);
    }

    public function testHandleCreatesRoleSuccessfully() : void {
        $permissions = [
            Permission::USER_READ->value,
            Permission::ROLE_READ->value,
        ];

        $command = $this->createCommand($permissions);

        $repository = $this->createMock(DbalRoleRepository::class);
        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(
                static fn (Role $role) : bool => $role->getName() === 'Test'
                    && $role->getDescription() === 'Test role'
                    && $role->getAdminLevel() === 1,
            ));

        $repository
            ->expects(self::once())
            ->method('savePermissions')
            ->with(
                self::isInstanceOf(RoleId::class),
                $permissions,
            );

        $repository
            ->expects(self::once())
            ->method('commit');

        $repository
            ->expects(self::never())
            ->method('rollBack');

        $handler = new CreateRoleHandler($repository);

        $result = $handler->handle($command);

        self::assertInstanceOf(RoleDTO::class, $result);

        $json = $result->jsonSerialize();

        self::assertSame('Test', $json['name']);
        self::assertSame('Test role', $json['description']);
        self::assertSame(1, $json['adminLevel']);
        self::assertSame($permissions, $json['permissions']);
    }

    public function testHandleCreatesRoleWithEmptyPermissions() : void {
        $command = $this->createCommand([]);

        $repository = $this->createMock(DbalRoleRepository::class);
        $repository
            ->expects(self::once())
            ->method('save');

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

        $handler = new CreateRoleHandler($repository);

        $result = $handler->handle($command);

        self::assertSame([], $result->jsonSerialize()['permissions']);
    }

    public function testHandleRollsBackOnSaveError() : void {
        $command = $this->createCommand();

        $repository = $this->createMock(DbalRoleRepository::class);
        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->expects(self::once())
            ->method('save')
            ->willThrowException(new RuntimeException('DB error'));

        $repository
            ->expects(self::never())
            ->method('savePermissions');

        $repository
            ->expects(self::never())
            ->method('commit');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $handler = new CreateRoleHandler($repository);

        $this->expectException(RuntimeException::class);

        $handler->handle($command);
    }

    public function testHandleRollsBackWhenRoleAlreadyExists() : void {
        $command = $this->createCommand();

        $repository = $this->createMock(DbalRoleRepository::class);
        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->expects(self::once())
            ->method('save')
            ->willThrowException(new RoleAlreadyExistsException('Rollen finns redan'));

        $repository
            ->expects(self::never())
            ->method('savePermissions');

        $repository
            ->expects(self::never())
            ->method('commit');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $handler = new CreateRoleHandler($repository);

        $this->expectException(RoleAlreadyExistsException::class);

        $handler->handle($command);
    }

    public function testHandleRollsBackWhenSavingPermissionsFails() : void {
        $permissions = [Permission::USER_READ->value, ];

        $command = $this->createCommand($permissions);

        $repository = $this->createMock(DbalRoleRepository::class);
        $repository
            ->expects(self::once())
            ->method('beginTransaction');

        $repository
            ->expects(self::once())
            ->method('save');

        $repository
            ->expects(self::once())
            ->method('savePermissions')
            ->with(
                self::isInstanceOf(RoleId::class),
                $permissions,
            )
            ->willThrowException(new RuntimeException('Failed to save permissions'));

        $repository
            ->expects(self::never())
            ->method('commit');

        $repository
            ->expects(self::once())
            ->method('rollBack');

        $handler = new CreateRoleHandler($repository);

        $this->expectException(RuntimeException::class);

        $handler->handle($command);
    }
}
