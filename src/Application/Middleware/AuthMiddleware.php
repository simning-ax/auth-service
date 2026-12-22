<?php

declare(strict_types=1);

namespace App\Application\Middleware;

use App\Application\Security\CurrentUserProvider;
use App\Domain\Exception\UnauthorizedException;
use App\Domain\ValueObjects\UserId;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

class AuthMiddleware implements MiddlewareInterface {
    public function __construct(private CurrentUserProvider $currentUserProvider) {
    }

    public function process(
        Request $request,
        Handler $handler,
    ) : Response {
        $userId = $request->getHeaderLine('X-User-Id');

        $permissions = $request->getHeaderLine(
            'X-Service-Permissions',
        );

        if ($userId === '') {
            throw new UnauthorizedException(
                'Authentication required',
            );
        }

        $currentUser = $this->currentUserProvider->createCurrentUser(
            new UserId($userId),
            $permissions !== '' ? explode(',', $permissions) : [],
        );

        return $handler->handle(
            $request->withAttribute(
                'currentUser',
                $currentUser,
            ),
        );
    }
}
