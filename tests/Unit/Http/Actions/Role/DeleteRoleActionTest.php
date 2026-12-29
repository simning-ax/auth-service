<?php

declare(strict_types=1);

namespace Http\Actions\Role;

use App\Application\Handlers\Role\DeleteRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\Role\DeleteRoleAction;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class DeleteRoleActionTest extends TestCase {
    public function testReturnsVoid() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $handler = $this->createMock(DeleteRoleHandler::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with(new RoleId('550e8400-e29b-41d4-a716-446655440000'));

        $action = new DeleteRoleAction($logger, $handler);

        $request = new ServerRequestFactory()
            ->createServerRequest('DELETE', '/roles/550e8400-e29b-41d4-a716-446655440000')
            ->withAttribute('id', '550e8400-e29b-41d4-a716-446655440000')
            ->withAttribute(
                'currentUser',
                new CurrentUser(
                    new UserId('550e8400-e29b-41d4-a716-446655440000'),
                    [],
                    [Permission::ROLE_DELETE->value],
                    50,
                ),
            );

        $response = new ResponseFactory()->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(204, $result->getStatusCode());

    }

    public function testThrowsForbiddenWithoutDeletePermission() : void {
        $handler = $this->createMock(DeleteRoleHandler::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $action = new DeleteRoleAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            [],
            50,
        );

        $roleId = '660e8400-e29b-41d4-a716-446655440000';

        $request = (new ServerRequestFactory())
            ->createServerRequest('DELETE', "/roles/$roleId")
            ->withAttribute('id', $roleId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }
}
