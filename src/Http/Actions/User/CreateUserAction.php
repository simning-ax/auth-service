<?php

declare(strict_types=1);

namespace App\Http\Actions\User;

use App\Application\Commands\User\CreateUserCommand;
use App\Application\Handlers\User\CreateUserHandler;
use App\Application\Validators\CreateUserRequestValidator;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\UserAlreadyExistsException;
use App\Domain\Exception\ValidationException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;

class CreateUserAction extends UserAction {
    public function __construct(LoggerInterface $logger, private CreateUserHandler $handler) {
        parent::__construct($logger);
    }

    /**
     * @throws UserAlreadyExistsException
     */
    protected function action() : Response {
        $data = (array)$this->request->getParsedBody();

        //Validera API-data
        $errors = CreateUserRequestValidator::validate($data);
        if (count($errors) > 0) {
            throw new ValidationException('Felaktig indata', $errors);
        }

        $userCommand = CreateUserCommand::fromRequest($data);

        $currentUser = $this->getCurrentUser();

        if (!$currentUser || !$currentUser->hasPermission(Permission::USER_CREATE)) {
            throw new ForbiddenException(
                'Saknar behörighet att skapa användare',
            );
        }

        $dto = $this->handler->handle($userCommand, $currentUser);

        return $this->respondWithData($dto, 201);

    }
}
