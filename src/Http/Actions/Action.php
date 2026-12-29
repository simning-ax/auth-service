<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\Auth\AuthenticationDTO;
use App\Domain\Exception\DomainRecordNotFoundException;
use Dflydev\FigCookies\FigResponseCookies;
use Dflydev\FigCookies\Modifier\SameSite;
use Dflydev\FigCookies\SetCookie;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpNotFoundException;

abstract class Action {
    protected Request $request;

    protected Response $response;

    /**
     * @var array <string, string>
     */
    protected array $args;

    public function __construct(protected LoggerInterface $logger) {
    }

    /**
     * @param string[] $args
     */
    public function __invoke(Request $request, Response $response, array $args) : Response {
        $this->request = $request;
        $this->response = $response;
        $this->args = $args;

        try {
            return $this->action();
        } catch (DomainRecordNotFoundException $e) {
            throw new HttpNotFoundException($this->request, $e->getMessage());
        }
    }

    /**
     * @throws DomainRecordNotFoundException
     * @throws HttpBadRequestException
     */
    abstract protected function action() : Response;

    /**
     * @return string[]
     */
    protected function getFormData() : array {
        return (array)$this->request->getParsedBody();
    }

    /**
     * @throws HttpBadRequestException
     */
    protected function resolveArg(string $name) : string {
        if (!isset($this->args[$name])) {
            throw new HttpBadRequestException($this->request, "Could not resolve argument `{$name}`.");
        }

        return $this->args[$name];
    }

    protected function getCurrentUser() : ?CurrentUser {
        return $this->request->getAttribute('currentUser');
    }

    protected function respondWithData(mixed $data = null, int $statusCode = 200) : Response {
        $payload = new ActionPayload($statusCode, $data);

        return $this->respond($payload);
    }

    protected function respond(ActionPayload $payload) : Response {
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        $this->response->getBody()->write($json);

        return $this->response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($payload->getStatusCode());
    }

    protected function setRefreshTokenCookie(Response $response, AuthenticationDTO $dto) : Response {
        $response = FigResponseCookies::set(
            $response,
            SetCookie::create('refreshToken')
                ->withValue($dto->getRefreshToken())
                ->withHttpOnly(true)
                ->withSecure(true)
                ->withSameSite(SameSite::strict())
                ->withPath('/auth/refresh'),
        );

        return $response;
    }
}
