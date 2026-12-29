<?php

declare(strict_types=1);

namespace Http\Actions\User;

use App\Application\Commands\User\UpdateUserCommand;
use App\Application\Handlers\User\UpdateUserHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\User\UserDTO;
use App\Domain\Entities\User;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\ValidationException;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\Email;
use App\Domain\ValueObjects\UserId;
use App\Http\Actions\User\UpdateUserAction;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class UpdateUserActionTest extends TestCase {
    public function testUpdatesOwnUserWithoutPermission() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $currentUser = $this->createCurrentUser(
            userId: '550e8400-e29b-41d4-a716-446655440000',
        );

        $dto = $this->createUserDTO();

        $handler = $this->createMock(UpdateUserHandler::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with(
                $this->isInstanceOf(UpdateUserCommand::class),
                $currentUser,
            )
            ->willReturn($dto);

        $action = new UpdateUserAction($logger, $handler);

        $request = new ServerRequestFactory()
            ->createServerRequest(
                'PUT',
                '/users/550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute(
                'id',
                '550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute('currentUser', $currentUser)
            ->withParsedBody($this->createRequestBody());

        $response = new ResponseFactory()->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());

        $payload = $this->decodeJsonResponse($result);

        self::assertSame(200, $payload['statusCode']);
        self::assertArrayHasKey('data', $payload);

        self::assertSame(
            '550e8400-e29b-41d4-a716-446655440000',
            $payload['data']['id'],
        );

        self::assertSame('test@example.com', $payload['data']['email']);
        self::assertSame('User', $payload['data']['firstName']);
        self::assertSame('Name', $payload['data']['lastName']);

        self::assertSame(
            ['11111111-1111-1111-1111-111111111111'],
            $payload['data']['roles'],
        );
    }

    /**
     * @param Permission[] $permissions
     */
    private function createCurrentUser(
        string $userId = '550e8400-e29b-41d4-a716-446655440002',
        array $permissions = [],
    ) : CurrentUser {
        return new CurrentUser(
            new UserId($userId),
            [],
            array_map(
                static fn (Permission $permission) : string => $permission->value,
                $permissions,
            ),
            50,
        );
    }

    private function createUserDTO() : UserDTO {
        $user = new User(
            new UserId('550e8400-e29b-41d4-a716-446655440000'),
            new Email('test@example.com'),
            'User',
            'Name',
            new DateTimeValue('2026-06-10T10:00:00+00:00'),
            new DateTimeValue('2026-06-10T10:00:00+00:00'),
            null,
        );

        return UserDTO::fromUser($user)->withRoles([
            '11111111-1111-1111-1111-111111111111',
        ]);
    }

    /**
     * @return array<string,mixed>
     */
    private function createRequestBody() : array {
        return [
            'id' => '550e8400-e29b-41d4-a716-446655440000',
            'email' => 'test@example.com',
            'firstName' => 'User',
            'lastName' => 'Name',
            'roles' => ['11111111-1111-1111-1111-111111111111'],
            'createdAt' => '2026-01-01T10:00:00+00:00',
            'updatedAt' => null,
            'deletedAt' => null,
        ];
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

    public function testUpdatesOtherUserWithPermission() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $currentUser = $this->createCurrentUser(
            permissions: [Permission::USER_UPDATE],
        );

        $dto = $this->createUserDTO();

        $handler = $this->createMock(UpdateUserHandler::class);

        $handler
            ->expects($this->once())
            ->method('handle')
            ->with(
                $this->isInstanceOf(UpdateUserCommand::class),
                $currentUser,
            )
            ->willReturn($dto);

        $action = new UpdateUserAction($logger, $handler);

        $request = new ServerRequestFactory()
            ->createServerRequest(
                'PUT',
                '/users/550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute(
                'id',
                '550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute('currentUser', $currentUser)
            ->withParsedBody($this->createRequestBody());

        $response = new ResponseFactory()->createResponse();

        $result = $action($request, $response, []);

        self::assertSame(200, $result->getStatusCode());
    }

    public function testThrowsForbiddenWhenUpdatingOtherUserWithoutPermission() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $currentUser = $this->createCurrentUser();

        $handler = $this->createMock(UpdateUserHandler::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $action = new UpdateUserAction($logger, $handler);

        $request = new ServerRequestFactory()
            ->createServerRequest(
                'PUT',
                '/users/550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute(
                'id',
                '550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute('currentUser', $currentUser)
            ->withParsedBody($this->createRequestBody());

        $response = new ResponseFactory()->createResponse();

        $this->expectException(ForbiddenException::class);

        $action($request, $response, []);
    }

    public function testUpdatesUserAndThrowsExceptionWhenRequestBodyIsInvalid() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $currentUser = $this->createCurrentUser(
            userId: '550e8400-e29b-41d4-a716-446655440000',
        );

        $handler = $this->createMock(UpdateUserHandler::class);

        $handler
            ->expects($this->never())
            ->method('handle');

        $action = new UpdateUserAction($logger, $handler);

        $requestBody = $this->createRequestBody();

        unset($requestBody['email']);

        $request = new ServerRequestFactory()
            ->createServerRequest(
                'PUT',
                '/users/550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute(
                'id',
                '550e8400-e29b-41d4-a716-446655440000',
            )
            ->withAttribute('currentUser', $currentUser)
            ->withParsedBody($requestBody);

        $response = new ResponseFactory()->createResponse();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Felaktig indata');

        $action($request, $response, []);
    }
}
