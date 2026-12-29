<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Validators;

use App\Application\Validators\UpdateRoleRequestValidator;
use App\Domain\Enums\Permission;
use PHPUnit\Framework\TestCase;

final class UpdateRoleRequestValidatorTest extends TestCase {
    /**
     * @return array<string, mixed>
     */
    private function validData() : array {
        return [
            'roleId' => '550e8400-e29b-41d4-a716-446655440000',
            'id' => '550e8400-e29b-41d4-a716-446655440000',
            'name' => 'User',
            'description' => 'Test Role',
            'adminLevel' => 1,
            'createdAt' => '2026-01-01 10:00:00',
            'permissions' => [
                Permission::USER_READ->value,
                Permission::ROLE_READ->value,
            ],
        ];
    }

    public function testValidDataReturnsNoErrors() : void {
        $errors = UpdateRoleRequestValidator::validate(
            $this->validData(),
        );

        self::assertSame([], $errors);
    }

    public function testEmptyPermissionsAreAllowed() : void {
        $data = $this->validData();
        $data['permissions'] = [];

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame([], $errors);
    }

    public function testMissingPermissions() : void {
        $data = $this->validData();
        unset($data['permissions']);

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Permissions is required.',
            $errors['permissions'],
        );
    }

    public function testPermissionsMustBeArray() : void {
        $data = $this->validData();
        $data['permissions'] = Permission::USER_READ->value;

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Permissions must be an array.',
            $errors['permissions'],
        );
    }

    public function testInvalidPermission() : void {
        $data = $this->validData();
        $data['permissions'] = [
            Permission::USER_READ->value,
            'invalid.permission',
        ];

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Invalid permission.',
            $errors['permissions'],
        );
    }

    public function testNonStringPermission() : void {
        $data = $this->validData();
        $data['permissions'] = [
            Permission::USER_READ->value,
            123,
        ];

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Invalid permission.',
            $errors['permissions'],
        );
    }

    public function testDuplicatePermissions() : void {
        $data = $this->validData();
        $data['permissions'] = [
            Permission::USER_READ->value,
            Permission::USER_READ->value,
        ];

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Duplicate permissions are not allowed.',
            $errors['permissions'],
        );
    }

    public function testMissingName() : void {
        $data = $this->validData();
        unset($data['name']);

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame('Name is required.', $errors['name']);
    }

    public function testMissingId() : void {
        $data = $this->validData();
        unset($data['id']);

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame('Id is required.', $errors['id']);
    }

    public function testIdsDoNotMatch() : void {
        $data = $this->validData();
        $data['roleId'] = '550e8400-e29b-41d4-a716-446655440011';

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame('Ids does not match.', $errors['id']);
    }

    public function testInvalidName() : void {
        $data = $this->validData();
        $data['name'] = str_repeat('A', 101);

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame('Name is too long.', $errors['name']);
    }

    public function testMissingDescription() : void {
        $data = $this->validData();
        unset($data['description']);

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Description is required.',
            $errors['description'],
        );
    }

    public function testDescriptionTooLong() : void {
        $data = $this->validData();
        $data['description'] = str_repeat('A', 256);

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Description is too long.',
            $errors['description'],
        );
    }

    public function testAdminLevelInvalid() : void {
        foreach ([-1, 101] as $adminLevel) {
            $data = $this->validData();
            $data['adminLevel'] = $adminLevel;

            $errors = UpdateRoleRequestValidator::validate($data);

            self::assertSame(
                'AdminLevel must be between 0 and 100.',
                $errors['adminLevel'],
            );
        }
    }

    public function testAdminLevelIsInvalid() : void {
        $data = $this->validData();
        $data['adminLevel'] = 'invalid';

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Admin level must be an integer.',
            $errors['adminLevel'],
        );
    }

    public function testCreatedAtInvalid() : void {
        $data = $this->validData();
        $data['createdAt'] = 'Invalid';

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Invalid created date.',
            $errors['createdAt'],
        );
    }

    public function testMissingCreatedAt() : void {
        $data = $this->validData();
        unset($data['createdAt']);

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Created at is required.',
            $errors['createdAt'],
        );
    }

    public function testUpdatedAtInvalid() : void {
        $data = $this->validData();
        $data['updatedAt'] = 'Invalid';

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Invalid updated date.',
            $errors['updatedAt'],
        );
    }

    public function testTooManyFields() : void {
        $data = $this->validData();
        $data['updatedAt'] = null;
        $data['extra'] = 'not allowed';

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertSame(
            'Too many fields.',
            $errors['tooManyFields'],
        );
    }

    public function testMultipleErrors() : void {
        $data = $this->validData();

        $data['roleId'] = '550e8400-e29b-41d4-a716-446655440011';
        unset($data['name']);
        $data['adminLevel'] = 'invalid';
        unset($data['permissions']);

        $errors = UpdateRoleRequestValidator::validate($data);

        self::assertCount(4, $errors);

        self::assertSame('Ids does not match.', $errors['id']);
        self::assertSame('Name is required.', $errors['name']);
        self::assertSame(
            'Admin level must be an integer.',
            $errors['adminLevel'],
        );
        self::assertSame(
            'Permissions is required.',
            $errors['permissions'],
        );
    }
}
