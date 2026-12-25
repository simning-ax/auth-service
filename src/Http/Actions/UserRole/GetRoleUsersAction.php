<?php

declare(strict_types=1);

namespace App\Http\Actions\UserRole;

use App\Application\Handlers\UserRole\GetUserRolesHandler;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\RoleId;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;

class GetRoleUsersAction extends UserRoleAction {
    public function __construct(
        LoggerInterface $logger,
        private GetUserRolesHandler $handler,
    ) {
        parent::__construct($logger);
    }

    protected function action() : Response {
        $id = $this->request->getAttribute('id');
        $roleId = new RoleId($id);

        $currentUser = $this->getCurrentUser();

        if (!$currentUser || !$currentUser->hasPermission(Permission::USER_ROLE_READ)) {
            throw new ForbiddenException(
                'Saknar behörighet att läsa användare med rollen',
            );
        }

        $usersDTO = $this->handler->getUsers($roleId);

        return $this->respondWithData($usersDTO);
    }
}
