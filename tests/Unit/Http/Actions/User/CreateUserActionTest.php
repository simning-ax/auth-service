<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Actions\User;

use App\Application\Commands\User\CreateUserCommand;
use App\Application\Handlers\User\CreateUserHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\User\UserDTO;
use App\Domain\Entities\User;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\ValidationException;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\Email;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\User\CreateUserAction;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class CreateUserActionTest extends TestCase {
    public function testCreatesUserAndReturns201WhenRequestBodyIsValid() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $user = new User(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-06-10T10:00:00+00:00'),
            null,
            null,
        );

        $dto = UserDTO::fromUser($user);

        $handler = $this->createMock(CreateUserHandler::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with($this->isInstanceOf(CreateUserCommand::class))
            ->willReturn($dto);

        $action = new CreateUserAction($logger, $handler);
        $currentUser = new CurrentUser(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            [],
            [Permission::USER_CREATE->value],
            10,
        );

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/users')
            ->withAttribute('currentUser', $currentUser)
            ->withParsedBody([
                'email' => 'test@example.com',
                'firstName' => 'User',
                'lastName' => 'Name',
            ]);

        $response = (new ResponseFactory())->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(201, $result->getStatusCode());

        $payload = $this->decodeJsonResponse($result);

        self::assertSame(201, $payload['statusCode']);

        self::assertArrayHasKey('data', $payload);

        self::assertSame(
            '550e8400-e29b-41d4-a716-446655440000',
            $payload['data']['id'],
        );

        self::assertSame(
            'test@example.com',
            $payload['data']['email'],
        );

        self::assertSame(
            'User',
            $payload['data']['firstName'],
        );

        self::assertSame(
            'Name',
            $payload['data']['lastName'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonResponse(ResponseInterface $response) : array {
        $body = (string)$response->getBody();

        self::assertNotSame('', $body);

        $decoded = json_decode($body, true);

        self::assertIsArray($decoded);

        return $decoded;
    }

    public function testCreatesUserAndThrowsExceptionWhenRequestBodyIsInvalid() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $handler = $this->createMock(CreateUserHandler::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $action = new CreateUserAction($logger, $handler);

        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/users')
            ->withParsedBody([
                'email' => 'test@',
                'firstName' => 'User',
                'lastName' => 'Name',
            ]);

        $response = (new ResponseFactory())->createResponse();


        self::expectException(ValidationException::class);

        $result = $action($request, $response, []);
    }

    public function testThrowsForbiddenWithoutCreatePermission() : void {
        $handler = $this->createMock(CreateUserHandler::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $action = new CreateUserAction(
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
            ->createServerRequest('POST', '/users')
            ->withParsedBody([
                'email' => 'new@example.com',
                'firstName' => 'New',
                'lastName' => 'User',
                'roles' => [],
            ])
            ->withAttribute('currentUser', $currentUser);

        $response = (new ResponseFactory())->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }
}
