<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Middleware;

use App\Application\Middleware\AuthMiddleware;
use App\Application\Security\CurrentUser;
use App\Application\Security\CurrentUserProvider;
use App\Domain\Enums\Permission;
use App\Domain\Exception\UnauthorizedException;
use App\Domain\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Request;

class AuthMiddlewareTest extends TestCase {
    public function testCreatesCurrentUserFromHeaders() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/users')
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000')
            ->withHeader('X-User-Roles', 'Admin,Leader')
            ->withHeader('X-Service-Permissions', 'users.read,users.create');

        $response = (new ResponseFactory())
            ->createResponse(200);

        $currentUserProvider = $this->createMock(CurrentUserProvider::class);
        $currentUserProvider
            ->expects($this->once())
            ->method('createCurrentUser')
            ->with(
                new UserId(
                    $request->getHeaderLine('X-User-Id'),
                ),
                explode(
                    ',',
                    $request->getHeaderLine('X-Service-Permissions'),
                ),
            )
            ->willReturn(
                new CurrentUser(
                    new UserId($request->getHeaderLine('X-User-Id')),
                    explode(',', $request->getHeaderLine('X-User-Roles')),
                    explode(',', $request->getHeaderLine('X-Service-Permissions')),
                    100,
                ),
            );

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler
            ->expects($this->once())
            ->method('handle')
            ->willReturnCallback(
                static function (Request $request) use ($response) : ResponseInterface {
                    $currentUser = $request->getAttribute('currentUser');

                    self::assertInstanceOf(CurrentUser::class, $currentUser);
                    self::assertSame('550e8400-e29b-41d4-a716-446655440000', $currentUser->getUserId()->toString());
                    self::assertSame(['Admin', 'Leader'], $currentUser->getRoles());
                    self::assertSame([Permission::USER_READ, Permission::USER_CREATE], $currentUser->getPermissions());

                    return $response;
                },
            );
        $middleware = new AuthMiddleware($currentUserProvider);

        $result = $middleware->process($request, $handler);

        self::assertSame($response, $result);
    }

    public function testThrowsUnauthorizedWhenUserIdIsMissing() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/users');

        $currentUserProvider = $this->createMock(CurrentUserProvider::class);
        $currentUserProvider
            ->expects($this->never())
            ->method('createCurrentUser');

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler
            ->expects($this->never())
            ->method('handle');

        $middleware = new AuthMiddleware($currentUserProvider, );

        $this->expectException(UnauthorizedException::class);

        $middleware->process($request, $handler);
    }

    public function testCreatesCurrentUserWithoutRolesOrPermissions() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/users')
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000');

        $currentUserProvider = $this->createMock(CurrentUserProvider::class);
        $currentUserProvider
            ->expects($this->once())
            ->method('createCurrentUser')
            ->with(
                new UserId($request->getHeaderLine('X-User-Id'), ),
                [],
            )
            ->willReturn(
                new CurrentUser(
                    new UserId($request->getHeaderLine('X-User-Id'), ),
                    [],
                    [],
                    100,
                ),
            );

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->willReturnCallback(
                static function (
                    ServerRequestInterface $request,
                ) : ResponseInterface {
                    $currentUser = $request->getAttribute('currentUser');
                    self::assertInstanceOf(CurrentUser::class, $currentUser);
                    self::assertSame([], $currentUser->getRoles());
                    self::assertSame([], $currentUser->getPermissions());

                    return (new ResponseFactory())
                        ->createResponse(200);
                },
            );

        $middleware = new AuthMiddleware($currentUserProvider, );

        $result = $middleware->process($request, $handler);

        self::assertSame(200, $result->getStatusCode());
    }
}
