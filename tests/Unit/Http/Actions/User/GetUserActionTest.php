<?php

declare(strict_types=1);

namespace Http\Actions\User;

use App\Application\Handlers\User\GetUserHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\User\UserDTO;
use App\Domain\Entities\User;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\Email;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\User\GetUserAction;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class GetUserActionTest extends TestCase {
    public function testReturnsUserDTO() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $userId = '550e8400-e29b-41d4-a716-446655440000';

        $handler = $this->createMock(GetUserHandler::class);

        $handler
            ->expects($this->once())
            ->method('getById')
            ->with(new UserId('550e8400-e29b-41d4-a716-446655440000'))
            ->willReturn($this->createUserDTO($userId));

        $action = new GetUserAction($logger, $handler);

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::USER_READ->value],
            10,
        );

        $request = new ServerRequestFactory()
            ->createServerRequest('GET', '/users/550e8400-e29b-41d4-a716-446655440000')
            ->withAttribute('currentUser', $currentUser)
            ->withAttribute('id', '550e8400-e29b-41d4-a716-446655440000');

        $response = new ResponseFactory()->createResponse();

        $result = $action($request, $response, []);
        self::assertSame(200, $result->getStatusCode());

        $payload = $this->decodeJsonResponse($result);

        self::assertArrayHasKey('data', $payload);

        self::assertIsArray($payload['data']);

        self::assertSame('test@example.com', $payload['data']['email']);
    }

    private function createUserDTO(string $userId) : UserDTO {
        return UserDTO::fromUser(
            new User(
                new UserId($userId),
                Email::fromString('test@example.com'),
                'Test',
                'User',
                new DateTimeValue('2026-01-01 00:00:00'),
                null,
                null,
            ),
        )->withRoles([]);
    }

    /**
     * @param ResponseInterface $response
     * @return array<string, mixed>
     */
    private function decodeJsonResponse($response) : array {
        $body = (string)$response->getBody();

        self::assertNotSame('', $body);

        $decoded = json_decode($body, true);

        self::assertIsArray($decoded);

        return $decoded;
    }

    public function testAllowsUserToReadOwnProfile() : void {
        $userId = '550e8400-e29b-41d4-a716-446655440000';

        $handler = $this->createMock(GetUserHandler::class);

        $handler
            ->expects($this->once())
            ->method('getById')
            ->with(new UserId($userId))
            ->willReturn($this->createUserDTO($userId));

        $action = new GetUserAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $currentUser = new CurrentUser(
            new UserId($userId),
            [],
            [],
            10,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', "/users/$userId")
            ->withAttribute('id', $userId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());
    }

    public function testAllowsUserWithReadPermissionToReadOtherUser() : void {
        $userId = '660e8400-e29b-41d4-a716-446655440000';

        $handler = $this->createMock(GetUserHandler::class);

        $handler
            ->expects($this->once())
            ->method('getById')
            ->with(new UserId($userId))
            ->willReturn($this->createUserDTO($userId));

        $action = new GetUserAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::USER_READ->value],
            10,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', "/users/$userId")
            ->withAttribute('id', $userId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());
    }

    public function testThrowsForbiddenWhenReadingOtherUserWithoutPermission() : void {
        $userId = '660e8400-e29b-41d4-a716-446655440000';

        $handler = $this->createMock(GetUserHandler::class);

        $handler
            ->expects($this->never())
            ->method('getById');

        $action = new GetUserAction(
            $this->createMock(LoggerInterface::class),
            $handler,
        );

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            [],
            10,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', "/users/$userId")
            ->withAttribute('id', $userId)
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }
}
