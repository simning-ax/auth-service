<?php

declare(strict_types=1);

namespace App\Http\Actions\Role;

use App\Application\Commands\Role\UpdateRoleCommand;
use App\Application\Handlers\Role\UpdateRoleHandler;
use App\Application\Validators\UpdateRoleRequestValidator;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\RoleAlreadyExistsException;
use App\Domain\Exception\ValidationException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;

class UpdateRoleAction extends RoleAction {
    public function __construct(
        LoggerInterface $logger,
        private UpdateRoleHandler $handler,
    ) {
        parent::__construct($logger);
    }

    /**
     * @throws RoleAlreadyExistsException
     */
    protected function action() : Response {
        $data = (array)$this->request->getParsedBody();
        $data['roleId'] = $this->request->getAttribute('id');

        $errors = UpdateRoleRequestValidator::validate($data);

        if (count($errors) > 0) {
            throw new ValidationException('Felaktig indata', $errors, );
        }

        $currentUser = $this->getCurrentUser();

        if (!$currentUser || !$currentUser->hasPermission(Permission::ROLE_UPDATE)) {
            throw new ForbiddenException('Saknar behörighet att uppdatera roller', );
        }

        $roleCommand = UpdateRoleCommand::fromRequest($data);

        $dto = $this->handler->handle($roleCommand, $currentUser);

        return $this->respondWithData($dto, 200);
    }
}
