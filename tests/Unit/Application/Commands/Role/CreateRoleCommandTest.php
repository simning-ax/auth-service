<?php

declare(strict_types=1);

namespace Application\Commands\Role;

use App\Application\Commands\Role\CreateRoleCommand;
use App\Domain\Enums\Permission;
use PHPUnit\Framework\TestCase;

final class CreateRoleCommandTest extends TestCase {
    public function testFromRequestMapsValuesCorrectly() : void {
        $data = [
            'name' => 'Test',
            'description' => 'Test role',
            'adminLevel' => 1,
            'permissions' => [
                Permission::USER_READ->value,
                Permission::ROLE_READ->value,
            ],
        ];

        $command = CreateRoleCommand::fromRequest($data);

        self::assertSame('Test', $command->name);
        self::assertSame('Test role', $command->description);
        self::assertSame(1, $command->adminLevel);
        self::assertSame(
            [
                Permission::USER_READ->value,
                Permission::ROLE_READ->value,
            ],
            $command->permissions,
        );
    }

    public function testNameIsTrimmedAndFirstCharacterUpper() : void {
        $data = [
            'name' => ' TEST ',
            'description' => 'Test user role',
            'adminLevel' => 1,
            'permissions' => [],
        ];

        $command = CreateRoleCommand::fromRequest($data);

        self::assertSame('Test', $command->name);
    }

    public function testDescriptionIsTrimmed() : void {
        $data = [
            'name' => 'Test',
            'description' => ' Test user role ',
            'adminLevel' => 1,
            'permissions' => [],
        ];

        $command = CreateRoleCommand::fromRequest($data);

        self::assertSame('Test user role', $command->description);
    }

    public function testAdminLevelIsCastToInt() : void {
        $data = [
            'name' => 'Test',
            'description' => 'Test user role',
            'adminLevel' => '1',
            'permissions' => [],
        ];

        $command = CreateRoleCommand::fromRequest($data);

        self::assertSame(1, $command->adminLevel);
    }

    public function testEmptyPermissionsArePreserved() : void {
        $data = [
            'name' => 'Test',
            'description' => 'Test role',
            'adminLevel' => 1,
            'permissions' => [],
        ];

        $command = CreateRoleCommand::fromRequest($data);

        self::assertSame([], $command->permissions);
    }
}
