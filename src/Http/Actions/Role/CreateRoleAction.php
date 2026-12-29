<?php

declare(strict_types=1);

namespace App\Http\Actions\Role;

use App\Application\Commands\Role\CreateRoleCommand;
use App\Application\Handlers\Role\CreateRoleHandler;
use App\Application\Validators\CreateRoleRequestValidator;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\RoleAlreadyExistsException;
use App\Domain\Exception\ValidationException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;
use Throwable;

class CreateRoleAction extends RoleAction {
    public function __construct(LoggerInterface $logger, private CreateRoleHandler $handler) {
        parent::__construct($logger);
    }

    /**
     * @throws RoleAlreadyExistsException
     * @throws Throwable
     */
    protected function action() : Response {
        $data = (array)$this->request->getParsedBody();

        //Validera API-data
        $errors = CreateRoleRequestValidator::validate($data);
        if (count($errors) > 0) {
            throw new ValidationException('Felaktig indata', $errors);
        }

        $roleCommand = CreateRoleCommand::fromRequest($data);

        $currentUser = $this->getCurrentUser();

        if (!$currentUser || !$currentUser->hasPermission(Permission::ROLE_CREATE)) {
            throw new ForbiddenException(
                'Saknar behörighet att skapa roller',
            );
        }

        $dto = $this->handler->handle($roleCommand);

        return $this->respondWithData($dto, 201);
    }
}
