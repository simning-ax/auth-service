<?php

declare(strict_types=1);

namespace App\Http\Actions\Role;

use App\Application\Handlers\Role\GetRoleHandler;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;

class GetAllRolesAction extends RoleAction {
    public function __construct(
        LoggerInterface $logger,
        private GetRoleHandler $handler,
    ) {
        parent::__construct($logger);
    }

    protected function action() : Response {
        $currentUser = $this->getCurrentUser();

        if (!$currentUser || !$currentUser->hasPermission(Permission::ROLE_READ)) {
            throw new ForbiddenException('Saknar behörighet att lista roller', );
        }

        $roleDTOs = $this->handler->getAll();

        return $this->respondWithData($roleDTOs);
    }
}
