<?php

declare(strict_types=1);

namespace App\Application\Handlers\Role;

use App\Application\Security\CurrentUser;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\RoleInUseException;
use App\Domain\ValueObjects\RoleId;

/**
 * @throws RoleInUseException if the role is in use by any user
 */
class DeleteRoleHandler extends RoleHandler {
    public function handle(RoleId $id, CurrentUser $currentUser) : void {
        $role = $this->repository->getById($id);

        if (!$currentUser->canManageRole($role->getAdminLevel())) {
            throw new ForbiddenException('Du får inte radera roller över din egen administrativa nivå', );
        }

        $this->repository->delete($id);
    }
}
