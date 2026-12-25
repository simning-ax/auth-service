<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Actions\User;

use App\Application\Handlers\User\GetUserHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\User\UserDTO;
use App\Domain\Entities\User;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\Email;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\User\GetAllUsersAction;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class GetAllUsersActionTest extends TestCase {
    public function testReturnsAllUsers() : void {
        $logger = $this->createMock(LoggerInterface::class);
        $users = [];
        $user = new User(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            new Email('a@test.com'),
            'User',
            'Name',
            new DateTimeValue('2026-06-10 10:00:00'),
            null,
            null,
        );
        $users[] = UserDTO::fromUser($user);

        $user = new User(
            new UserId('660e8400-e29b-41d4-a716-446655440000'),
            new Email('b@test.com'),
            'User',
            'Name',
            new DateTimeValue('2026-06-10 10:00:00'),
            new DateTimeValue('2026-06-11 11:00:00'),
            null,
        );
        $users[] = UserDTO::fromUser($user);

        $handler = $this->createMock(GetUserHandler::class);

        $handler
            ->expects($this->once())
            ->method('getAll')
            ->willReturn($users);

        $action = new GetAllUsersAction($logger, $handler);

        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::USER_READ->value],
            10,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/users')
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());

        $payload = $this->decodeJsonResponse($result);

        self::assertArrayHasKey('data', $payload);

        self::assertIsArray($payload['data']);

        self::assertCount(2, $payload['data']);

        self::assertSame('a@test.com', $payload['data'][0]['email']);
        self::assertSame('b@test.com', $payload['data'][1]['email']);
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

    public function testAllowsUserWithReadPermission() : void {
        $handler = $this->createMock(GetUserHandler::class);

        $handler
            ->expects($this->once())
            ->method('getAll')
            ->willReturn([]);

        $action = new GetAllUsersAction(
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
            ->createServerRequest('GET', '/users')
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());

        $payload = json_decode(
            (string)$result->getBody(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame([], $payload['data']);

    }

    public function testThrowsForbiddenWithoutReadPermission() : void {
        $handler = $this->createMock(GetUserHandler::class);

        $handler
            ->expects($this->never())
            ->method('getAll');

        $action = new GetAllUsersAction(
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
            ->createServerRequest('GET', '/users')
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }
}
