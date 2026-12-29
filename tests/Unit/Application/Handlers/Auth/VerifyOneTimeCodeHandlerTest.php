<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Handlers\Auth;

use App\Application\Commands\Auth\VerifyOneTimeCodeCommand;
use App\Application\Handlers\Auth\VerifyOneTimeCodeHandler;
use App\Application\Services\JwtService;
use App\Application\Services\MailService;
use App\Domain\DataTransportObjects\Auth\AuthenticationDTO;
use App\Domain\Entities\OneTimeCode;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ValidationException;
use App\Domain\Repositories\OneTimeCodeRepository;
use App\Domain\Repositories\RoleRepository;
use App\Domain\Repositories\UserRepository;
use App\Domain\Repositories\UserRoleRepository;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\Email;
use App\Domain\ValueObjects\OneTimeCodeId;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

final class VerifyOneTimeCodeHandlerTest extends TestCase {
    private function createUser() : User {
        return new User(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
            null,
        );
    }

    private function createOneTimeCode(
        User $user,
        string $code = '123456',
    ) : OneTimeCode {
        return new OneTimeCode(
            new OneTimeCodeId(),
            $user->getId(),
            hash('sha256', $code),
            new DateTimeValue('+10 minutes'),
            null,
            new DateTimeValue('now'),
        );
    }

    private function createRole(
        string $id,
        string $name,
    ) : Role {
        return new Role(
            new RoleId($id),
            $name,
            $name . ' role',
            10,
            new DateTimeValue('now'),
            null,
        );
    }

    public function testHandleReturnsJwtAndUser() : void {
        $user = $this->createUser();
        $oneTimeCode = $this->createOneTimeCode($user);

        $roles = [
            $this->createRole(
                '660e8400-e29b-41d4-a716-446655440000',
                'Leader',
            ),
        ];

        $permissions = [
            Permission::USER_READ->value,
            Permission::ROLE_READ->value,
        ];

        $userRepository = $this->createMock(UserRepository::class);

        $userRepository
            ->expects($this->once())
            ->method('getByEmail')
            ->with('test@example.com')
            ->willReturn($user);

        $oneTimeCodeRepository = $this->createMock(OneTimeCodeRepository::class);

        $oneTimeCodeRepository
            ->expects($this->once())
            ->method('getActiveCodeByUserId')
            ->with($user->getId())
            ->willReturn($oneTimeCode);

        $oneTimeCodeRepository
            ->expects($this->once())
            ->method('save');

        $userRoleRepository = $this->createMock(UserRoleRepository::class);

        $userRoleRepository
            ->expects($this->once())
            ->method('getRoles')
            ->with($user->getId())
            ->willReturn($roles);

        $roleRepository = $this->createMock(RoleRepository::class);

        $roleRepository
            ->expects($this->once())
            ->method('getPermissions')
            ->with($roles[0]->getId())
            ->willReturn($permissions);

        $jwtService = $this->createMock(JwtService::class);

        $jwtService
            ->expects($this->once())
            ->method('createAccessToken')
            ->with($user, $roles)
            ->willReturn('jwt-token');

        $jwtService
            ->expects($this->once())
            ->method('createRefreshToken')
            ->with($user)
            ->willReturn('refresh-token');

        $handler = new VerifyOneTimeCodeHandler(
            $userRepository,
            $oneTimeCodeRepository,
            $this->createMock(MailService::class),
            $userRoleRepository,
            $jwtService,
            $roleRepository,
        );

        $result = $handler->handle(
            new VerifyOneTimeCodeCommand(
                new Email('test@example.com'),
                '123456',
            ),
        );

        self::assertInstanceOf(AuthenticationDTO::class, $result);

        $data = $result->jsonSerialize();
        $userData = $data['user']->jsonSerialize();

        self::assertSame('jwt-token', $data['accessToken']);
        self::assertSame(['Leader'], $userData['roles']);
        self::assertSame($permissions, $userData['permissions']);
    }

    public function testHandleCombinesPermissionsFromMultipleRoles() : void {
        $user = $this->createUser();
        $oneTimeCode = $this->createOneTimeCode($user);

        $roles = [
            $this->createRole(
                '660e8400-e29b-41d4-a716-446655440000',
                'Administrator',
            ),
            $this->createRole(
                '660e8400-e29b-41d4-a716-446655440001',
                'Leader',
            ),
        ];

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getByEmail')
            ->willReturn($user);

        $oneTimeCodeRepository = $this->createMock(OneTimeCodeRepository::class);
        $oneTimeCodeRepository
            ->method('getActiveCodeByUserId')
            ->willReturn($oneTimeCode);

        $userRoleRepository = $this->createMock(UserRoleRepository::class);
        $userRoleRepository
            ->method('getRoles')
            ->willReturn($roles);

        $roleRepository = $this->createMock(RoleRepository::class);

        $roleRepository
            ->expects($this->exactly(2))
            ->method('getPermissions')
            ->willReturnCallback(
                static function (RoleId $roleId) use ($roles) : array {
                    if ($roleId->toString() === $roles[0]->getId()->toString()) {
                        return [
                            Permission::USER_READ->value,
                            Permission::ROLE_READ->value,
                        ];
                    }

                    return [
                        Permission::USER_READ->value,
                        Permission::USER_UPDATE->value,
                    ];
                },
            );

        $jwtService = $this->createMock(JwtService::class);
        $jwtService
            ->method('createAccessToken')
            ->willReturn('jwt-token');

        $jwtService
            ->method('createRefreshToken')
            ->willReturn('refresh-token');

        $handler = new VerifyOneTimeCodeHandler(
            $userRepository,
            $oneTimeCodeRepository,
            $this->createMock(MailService::class),
            $userRoleRepository,
            $jwtService,
            $roleRepository,
        );

        $result = $handler->handle(
            new VerifyOneTimeCodeCommand(
                new Email('test@example.com'),
                '123456',
            ),
        );

        $data = $result->jsonSerialize();
        $userData = $data['user']->jsonSerialize();

        self::assertSame(
            [
                Permission::USER_READ->value,
                Permission::ROLE_READ->value,
                Permission::USER_UPDATE->value,
            ],
            $userData['permissions'],
        );

        self::assertSame(
            ['Administrator', 'Leader'],
            $userData['roles'],
        );
    }

    public function testHandleReturnsEmptyPermissionsWhenUserHasNoRoles() : void {
        $user = $this->createUser();
        $oneTimeCode = $this->createOneTimeCode($user);

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getByEmail')
            ->willReturn($user);

        $oneTimeCodeRepository = $this->createMock(OneTimeCodeRepository::class);
        $oneTimeCodeRepository
            ->method('getActiveCodeByUserId')
            ->willReturn($oneTimeCode);

        $userRoleRepository = $this->createMock(UserRoleRepository::class);
        $userRoleRepository
            ->method('getRoles')
            ->willReturn([]);

        $roleRepository = $this->createMock(RoleRepository::class);
        $roleRepository
            ->expects($this->never())
            ->method('getPermissions');

        $jwtService = $this->createMock(JwtService::class);
        $jwtService
            ->method('createAccessToken')
            ->willReturn('jwt-token');

        $jwtService
            ->method('createRefreshToken')
            ->willReturn('refresh-token');

        $handler = new VerifyOneTimeCodeHandler(
            $userRepository,
            $oneTimeCodeRepository,
            $this->createMock(MailService::class),
            $userRoleRepository,
            $jwtService,
            $roleRepository,
        );

        $result = $handler->handle(
            new VerifyOneTimeCodeCommand(
                new Email('test@example.com'),
                '123456',
            ),
        );

        $userData = $result->jsonSerialize()['user']->jsonSerialize();

        self::assertSame([], $userData['roles']);
        self::assertSame([], $userData['permissions']);
    }

    public function testHandleThrowsValidationExceptionWhenCodeIsInvalid() : void {
        $user = $this->createUser();

        $oneTimeCode = new OneTimeCode(
            new OneTimeCodeId(),
            $user->getId(),
            '123456',
            new DateTimeValue('+10 minutes'),
            null,
            new DateTimeValue('now'),
        );

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getByEmail')
            ->willReturn($user);

        $oneTimeCodeRepository = $this->createMock(OneTimeCodeRepository::class);
        $oneTimeCodeRepository
            ->method('getActiveCodeByUserId')
            ->willReturn($oneTimeCode);

        $handler = new VerifyOneTimeCodeHandler(
            $userRepository,
            $oneTimeCodeRepository,
            $this->createMock(MailService::class),
            $this->createMock(UserRoleRepository::class),
            $this->createMock(JwtService::class),
            $this->createMock(RoleRepository::class),
        );

        $this->expectException(ValidationException::class);

        $handler->handle(
            new VerifyOneTimeCodeCommand(
                new Email('test@example.com'),
                '999999',
            ),
        );
    }

    public function testHandleThrowsValidationExceptionWhenCodeIsConsumed() : void {
        $user = $this->createUser();

        $oneTimeCode = new OneTimeCode(
            new OneTimeCodeId(),
            $user->getId(),
            '123456',
            new DateTimeValue('+10 minutes'),
            new DateTimeValue('now'),
            new DateTimeValue('now'),
        );

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getByEmail')
            ->willReturn($user);

        $oneTimeCodeRepository = $this->createMock(OneTimeCodeRepository::class);
        $oneTimeCodeRepository
            ->method('getActiveCodeByUserId')
            ->willReturn($oneTimeCode);

        $handler = new VerifyOneTimeCodeHandler(
            $userRepository,
            $oneTimeCodeRepository,
            $this->createMock(MailService::class),
            $this->createMock(UserRoleRepository::class),
            $this->createMock(JwtService::class),
            $this->createMock(RoleRepository::class),
        );

        $this->expectException(ValidationException::class);

        $handler->handle(
            new VerifyOneTimeCodeCommand(
                new Email('test@example.com'),
                '123456',
            ),
        );
    }

    public function testHandleThrowsValidationExceptionWhenCodeIsExpired() : void {
        $user = $this->createUser();

        $oneTimeCode = new OneTimeCode(
            new OneTimeCodeId(),
            $user->getId(),
            '123456',
            new DateTimeValue('-10 minutes'),
            null,
            new DateTimeValue('now'),
        );

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getByEmail')
            ->willReturn($user);

        $oneTimeCodeRepository = $this->createMock(OneTimeCodeRepository::class);
        $oneTimeCodeRepository
            ->method('getActiveCodeByUserId')
            ->willReturn($oneTimeCode);

        $handler = new VerifyOneTimeCodeHandler(
            $userRepository,
            $oneTimeCodeRepository,
            $this->createMock(MailService::class),
            $this->createMock(UserRoleRepository::class),
            $this->createMock(JwtService::class),
            $this->createMock(RoleRepository::class),
        );

        $this->expectException(ValidationException::class);

        $handler->handle(
            new VerifyOneTimeCodeCommand(
                new Email('test@example.com'),
                '123456',
            ),
        );
    }

    public function testHandleThrowsValidationExceptionWhenUserIsNotFound() : void {
        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getByEmail')
            ->willReturn(null);

        $oneTimeCodeRepository = $this->createMock(OneTimeCodeRepository::class);
        $oneTimeCodeRepository
            ->expects($this->never())
            ->method('getActiveCodeByUserId');

        $handler = new VerifyOneTimeCodeHandler(
            $userRepository,
            $oneTimeCodeRepository,
            $this->createMock(MailService::class),
            $this->createMock(UserRoleRepository::class),
            $this->createMock(JwtService::class),
            $this->createMock(RoleRepository::class),
        );

        $this->expectException(ValidationException::class);

        $handler->handle(
            new VerifyOneTimeCodeCommand(
                new Email('test@example.com'),
                '123456',
            ),
        );
    }
}
