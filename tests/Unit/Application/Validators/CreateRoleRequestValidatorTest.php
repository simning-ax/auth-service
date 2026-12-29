<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Validators;

use App\Application\Validators\CreateRoleRequestValidator;
use App\Domain\Enums\Permission;
use PHPUnit\Framework\TestCase;

final class CreateRoleRequestValidatorTest extends TestCase {
    /**
     * @return array<string, mixed>
     */
    private function validData() : array {
        return [
            'name' => 'Test',
            'description' => 'Test role',
            'adminLevel' => 1,
            'permissions' => [
                Permission::USER_READ->value,
                Permission::ROLE_READ->value,
            ],
        ];
    }

    public function testValidDataReturnsNoErrors() : void {
        $errors = CreateRoleRequestValidator::validate(
            $this->validData(),
        );

        self::assertSame([], $errors);
    }

    public function testEmptyPermissionsAreAllowed() : void {
        $data = $this->validData();
        $data['permissions'] = [];

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertSame([], $errors);
    }

    public function testMissingPermissions() : void {
        $data = $this->validData();
        unset($data['permissions']);

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertArrayHasKey('permissions', $errors);
        self::assertSame('Permissions is required.', $errors['permissions']);
    }

    public function testPermissionsMustBeArray() : void {
        $data = $this->validData();
        $data['permissions'] = Permission::USER_READ->value;

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertArrayHasKey('permissions', $errors);
        self::assertSame('Permissions must be an array.', $errors['permissions']);
    }

    public function testInvalidPermission() : void {
        $data = $this->validData();
        $data['permissions'] = [
            Permission::USER_READ->value,
            'invalid.permission',
        ];

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertArrayHasKey('permissions', $errors);
        self::assertSame('Invalid permission.', $errors['permissions']);
    }

    public function testNonStringPermission() : void {
        $data = $this->validData();
        $data['permissions'] = [
            Permission::USER_READ->value,
            123,
        ];

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertArrayHasKey('permissions', $errors);
        self::assertSame('Invalid permission.', $errors['permissions']);
    }

    public function testDuplicatePermissions() : void {
        $data = $this->validData();
        $data['permissions'] = [
            Permission::USER_READ->value,
            Permission::USER_READ->value,
        ];

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertArrayHasKey('permissions', $errors);
        self::assertSame('Duplicate permissions are not allowed.', $errors['permissions']);
    }

    public function testMissingName() : void {
        $data = $this->validData();
        unset($data['name']);

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertSame('Name is required.', $errors['name']);
    }

    public function testMissingDescription() : void {
        $data = $this->validData();
        unset($data['description']);

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertSame('Description is required.', $errors['description']);
    }

    public function testMissingAdminLevel() : void {
        $data = $this->validData();
        unset($data['adminLevel']);

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertSame('AdminLevel is required.', $errors['adminLevel']);
    }

    public function testNameTooLong() : void {
        $data = $this->validData();
        $data['name'] = str_repeat('A', 101);

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertSame('Name is too long (max 100 characters).', $errors['name']);
    }

    public function testDescriptionTooLong() : void {
        $data = $this->validData();
        $data['description'] = str_repeat('A', 256);

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertSame('Description is too long (max 255 characters).', $errors['description']);
    }

    public function testAdminLevelIsInvalid() : void {
        $data = $this->validData();
        $data['adminLevel'] = 'High';

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertSame('AdminLevel must be a valid integer.', $errors['adminLevel']);
    }

    public function testAdminLevelIsOutOfRange() : void {
        foreach ([-1, 101] as $adminLevel) {
            $data = $this->validData();
            $data['adminLevel'] = $adminLevel;

            $errors = CreateRoleRequestValidator::validate($data);

            self::assertSame('AdminLevel must be between 0 and 100.', $errors['adminLevel']);
        }
    }

    public function testTooManyFields() : void {
        $data = $this->validData();
        $data['extra'] = 'not allowed';

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertSame('Too many fields.', $errors['tooManyFields']);
    }

    public function testMultipleErrors() : void {
        $data = $this->validData();
        $data['adminLevel'] = 101;
        $data['extra'] = 'x';

        $errors = CreateRoleRequestValidator::validate($data);

        self::assertCount(2, $errors);

        self::assertSame('AdminLevel must be between 0 and 100.', $errors['adminLevel']);

        self::assertSame('Too many fields.', $errors['tooManyFields']);
    }
}
