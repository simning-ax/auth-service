<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\DataTransportObjects\User;

use App\Domain\DataTransportObjects\User\UserDTO;
use App\Domain\Entities\User;
use App\Domain\Enums\Permission;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\Email;
use App\Domain\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

final class UserDTOTest extends TestCase {
    private function createUser() : User {
        return new User(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01T10:00:00+00:00'),
            null,
            null,
        );
    }

    public function testFromUserCreatesDto() : void {
        $user = $this->createUser();

        $dto = UserDTO::fromUser($user);

        $data = $dto->jsonSerialize();

        self::assertSame(
            '550e8400-e29b-41d4-a716-446655440000',
            $data['id'],
        );

        self::assertSame('test@example.com', $data['email']);
        self::assertSame('User', $data['firstName']);
        self::assertSame('Name', $data['lastName']);
        self::assertSame([], $data['permissions']);
    }

    public function testJsonSerializeReturnsCorrectStructure() : void {
        $dto = UserDTO::fromUser($this->createUser());

        $data = $dto->jsonSerialize();

        self::assertArrayHasKey('id', $data);
        self::assertArrayHasKey('email', $data);
        self::assertArrayHasKey('firstName', $data);
        self::assertArrayHasKey('lastName', $data);
        self::assertArrayHasKey('roles', $data);
        self::assertArrayHasKey('permissions', $data);
    }

    public function testWithPermissionsIncludesPermissionsInJson() : void {
        $permissions = [
            Permission::USER_READ->value,
            Permission::ROLE_READ->value,
        ];

        $dto = UserDTO::fromUser($this->createUser())
            ->withPermissions($permissions);

        self::assertSame(
            $permissions,
            $dto->jsonSerialize()['permissions'],
        );
    }

    public function testWithPermissionsDoesNotModifyOriginalDto() : void {
        $originalDto = UserDTO::fromUser($this->createUser());

        $newDto = $originalDto->withPermissions([
            Permission::USER_READ->value,
        ]);

        self::assertSame(
            [],
            $originalDto->jsonSerialize()['permissions'],
        );

        self::assertSame(
            [Permission::USER_READ->value],
            $newDto->jsonSerialize()['permissions'],
        );

        self::assertNotSame($originalDto, $newDto);
    }

    public function testWithEmptyPermissions() : void {
        $dto = UserDTO::fromUser($this->createUser())
            ->withPermissions([]);

        self::assertSame(
            [],
            $dto->jsonSerialize()['permissions'],
        );
    }

    public function testWithRolesAndPermissions() : void {
        $roles = ['Administrator', 'Leader'];

        $permissions = [
            Permission::USER_READ->value,
            Permission::USER_UPDATE->value,
        ];

        $dto = UserDTO::fromUser($this->createUser())
            ->withRoles($roles)
            ->withPermissions($permissions);

        $data = $dto->jsonSerialize();

        self::assertSame($roles, $data['roles']);
        self::assertSame($permissions, $data['permissions']);
    }
}
