<?php

declare(strict_types=1);

use App\Application\Commands\Auth\RefreshAccessTokenCommand;
use App\Application\Handlers\Auth\RefreshAccessTokenHandler;
use App\Application\Services\JwtService;
use App\Domain\DataTransportObjects\Auth\AuthenticationDTO;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ValidationException;
use App\Domain\Repositories\RoleRepository;
use App\Domain\Repositories\UserRepository;
use App\Domain\Repositories\UserRoleRepository;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\Email;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use Firebase\JWT\ExpiredException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class RefreshAccessTokenHandlerTest extends TestCase {
    private function createUser() : User {
        return new User(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            Email::fromString('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-01-01 00:00:00'),
            null,
            null,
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

    public function testHandleCreatesNewTokens() : void {
        $user = $this->createUser();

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

        $jwtService = $this->createMock(JwtService::class);

        $jwtService
            ->expects($this->once())
            ->method('verify')
            ->with('refresh-token')
            ->willReturn([
                'sub' => '550e8400-e29b-41d4-a716-446655440000',
                'type' => 'refresh',
            ]);

        $jwtService
            ->expects($this->once())
            ->method('createAccessToken')
            ->with($user, $roles)
            ->willReturn('new-access-token');

        $jwtService
            ->expects($this->once())
            ->method('createRefreshToken')
            ->with($user)
            ->willReturn('new-refresh-token');

        $userRepository = $this->createMock(UserRepository::class);

        $userRepository
            ->expects($this->once())
            ->method('getById')
            ->willReturn($user);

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

        $handler = new RefreshAccessTokenHandler(
            $jwtService,
            $userRepository,
            $userRoleRepository,
            $roleRepository,
        );

        $result = $handler->handle(
            new RefreshAccessTokenCommand('refresh-token'),
        );

        self::assertInstanceOf(AuthenticationDTO::class, $result);

        $data = $result->jsonSerialize();
        $userData = $data['user']->jsonSerialize();

        self::assertSame('new-access-token', $data['accessToken']);
        self::assertSame(['Leader'], $userData['roles']);
        self::assertSame($permissions, $userData['permissions']);
    }

    public function testHandleCombinesPermissionsFromMultipleRoles() : void {
        $user = $this->createUser();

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

        $jwtService = $this->createMock(JwtService::class);

        $jwtService
            ->method('verify')
            ->willReturn([
                'sub' => $user->getId()->toString(),
                'type' => 'refresh',
            ]);

        $jwtService
            ->method('createAccessToken')
            ->willReturn('new-access-token');

        $jwtService
            ->method('createRefreshToken')
            ->willReturn('new-refresh-token');

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getById')
            ->willReturn($user);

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

        $handler = new RefreshAccessTokenHandler(
            $jwtService,
            $userRepository,
            $userRoleRepository,
            $roleRepository,
        );

        $result = $handler->handle(
            new RefreshAccessTokenCommand('refresh-token'),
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

        $jwtService = $this->createMock(JwtService::class);

        $jwtService
            ->method('verify')
            ->willReturn([
                'sub' => $user->getId()->toString(),
                'type' => 'refresh',
            ]);

        $jwtService
            ->method('createAccessToken')
            ->willReturn('new-access-token');

        $jwtService
            ->method('createRefreshToken')
            ->willReturn('new-refresh-token');

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->method('getById')
            ->willReturn($user);

        $userRoleRepository = $this->createMock(UserRoleRepository::class);
        $userRoleRepository
            ->method('getRoles')
            ->willReturn([]);

        $roleRepository = $this->createMock(RoleRepository::class);

        $roleRepository
            ->expects($this->never())
            ->method('getPermissions');

        $handler = new RefreshAccessTokenHandler(
            $jwtService,
            $userRepository,
            $userRoleRepository,
            $roleRepository,
        );

        $result = $handler->handle(
            new RefreshAccessTokenCommand('refresh-token'),
        );

        $data = $result->jsonSerialize();
        $userData = $data['user']->jsonSerialize();

        self::assertSame([], $userData['roles']);
        self::assertSame([], $userData['permissions']);
    }

    public function testHandleThrowsExceptionWhenTokenIsNotRefresh() : void {
        $jwtService = $this->createMock(JwtService::class);

        $jwtService
            ->expects($this->once())
            ->method('verify')
            ->willReturn([
                'sub' => '550e8400-e29b-41d4-a716-446655440000',
                'type' => 'access',
            ]);

        $handler = new RefreshAccessTokenHandler(
            $jwtService,
            $this->createMock(UserRepository::class),
            $this->createMock(UserRoleRepository::class),
            $this->createMock(RoleRepository::class),
        );

        $this->expectException(ValidationException::class);

        $handler->handle(
            new RefreshAccessTokenCommand('access-token'),
        );
    }

    public function testHandleBubblesUpJwtException() : void {
        $jwtService = $this->createMock(JwtService::class);

        $jwtService
            ->expects($this->once())
            ->method('verify')
            ->willThrowException(
                new RuntimeException('Invalid token'),
            );

        $handler = new RefreshAccessTokenHandler(
            $jwtService,
            $this->createMock(UserRepository::class),
            $this->createMock(UserRoleRepository::class),
            $this->createMock(RoleRepository::class),
        );

        $this->expectException(RuntimeException::class);

        $handler->handle(
            new RefreshAccessTokenCommand('broken-token'),
        );
    }

    public function testHandleThrowsValidationExceptionForExpiredToken() : void {
        $jwtService = $this->createMock(JwtService::class);

        $jwtService
            ->expects($this->once())
            ->method('verify')
            ->willThrowException(
                new ExpiredException('Expired token'),
            );

        $handler = new RefreshAccessTokenHandler(
            $jwtService,
            $this->createMock(UserRepository::class),
            $this->createMock(UserRoleRepository::class),
            $this->createMock(RoleRepository::class),
        );

        $this->expectException(ValidationException::class);

        $handler->handle(
            new RefreshAccessTokenCommand('expired-token'),
        );
    }
}
