<?php

declare(strict_types=1);

namespace Application\Commands\Role;

use App\Application\Commands\Role\UpdateRoleCommand;
use App\Domain\Enums\Permission;
use PHPUnit\Framework\TestCase;

final class UpdateRoleCommandTest extends TestCase {
    /**
     * @param string[] $permissions
     * @return array<string,mixed>
     */
    private function validData(array $permissions = []) : array {
        return [
            'id' => '550e8400-e29b-41d4-a716-446655440000',
            'name' => 'Test Role',
            'description' => 'Test Role',
            'adminLevel' => 1,
            'createdAt' => '2026-01-01 10:00:00',
            'updatedAt' => '2026-01-01 10:00:01',
            'permissions' => $permissions,
        ];
    }

    public function testFromRequestMapsValuesCorrectly() : void {
        $permissions = [
            Permission::USER_READ->value,
            Permission::ROLE_READ->value,
        ];

        $command = UpdateRoleCommand::fromRequest(
            $this->validData($permissions),
        );

        self::assertSame(
            '550e8400-e29b-41d4-a716-446655440000',
            $command->id->toString(),
        );

        self::assertSame('Test role', $command->name);
        self::assertSame('Test Role', $command->description);
        self::assertSame(1, $command->adminLevel);
        self::assertSame($permissions, $command->permissions);
        self::assertSame(
            '2026-01-01 10:00:00',
            $command->createdAt->toString(),
        );
        self::assertSame(
            '2026-01-01 10:00:01',
            $command->updatedAt?->toString(),
        );
    }

    public function testNameIsTrimmedAndUppercasedFirst() : void {
        $data = $this->validData();
        $data['name'] = ' test role ';

        $command = UpdateRoleCommand::fromRequest($data);

        self::assertSame('Test role', $command->name);
    }

    public function testDescriptionIsTrimmed() : void {
        $data = $this->validData();
        $data['description'] = ' test role ';

        $command = UpdateRoleCommand::fromRequest($data);

        self::assertSame('test role', $command->description);
    }

    public function testEmptyPermissionsArePreserved() : void {
        $command = UpdateRoleCommand::fromRequest(
            $this->validData([]),
        );

        self::assertSame([], $command->permissions);
    }

    public function testUpdatedAtCanBeNull() : void {
        $data = $this->validData();
        $data['updatedAt'] = null;

        $command = UpdateRoleCommand::fromRequest($data);

        self::assertNull($command->updatedAt);
    }
}
