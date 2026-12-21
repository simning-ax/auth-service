<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Middleware;

use App\Application\Middleware\AuthMiddleware;
use App\Application\Security\CurrentUser;
use App\Domain\Enums\Permission;
use App\Domain\Exception\UnauthorizedException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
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
        $middleware = new AuthMiddleware();

        $result = $middleware->process($request, $handler);

        self::assertSame($response, $result);
    }

    public function testThrowsUnauthorizedWhenUserIdIsMissing() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/users');

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $middleware = new AuthMiddleware();

        $this->expectException(UnauthorizedException::class);

        $middleware->process($request, $handler);
    }

    public function testCreatesCurrentUserWithoutRolesOrPermissions() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/users')
            ->withHeader('X-User-Id', '550e8400-e29b-41d4-a716-446655440000');

        $handler = $this->createMock(RequestHandlerInterface::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with(
                $this->callback(
                    static function ($request) : bool {
                        $currentUser = $request->getAttribute(
                            'currentUser',
                        );

                        return $currentUser instanceof CurrentUser
                            && $currentUser->getRoles() === []
                            && $currentUser->getPermissions() === [];
                    },
                ),
            )
            ->willReturn(
                (new ResponseFactory())->createResponse(200),
            );

        $middleware = new AuthMiddleware();

        $result = $middleware->process($request, $handler);

        self::assertInstanceOf(ResponseInterface::class, $result);
    }
}
