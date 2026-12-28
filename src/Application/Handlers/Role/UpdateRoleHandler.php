<?php

declare(strict_types=1);

namespace App\Application\Handlers\Role;

use App\Application\Commands\Role\UpdateRoleCommand;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\Role\RoleDTO;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\DateTimeValue;
use Throwable;

class UpdateRoleHandler extends RoleHandler {
    public function handle(UpdateRoleCommand $command, CurrentUser $currentUser) : RoleDTO {
        $this->repository->beginTransaction();

        try {
            $role = $this->repository->getById($command->id);

            if (!$currentUser->canManageRole($role->getAdminLevel())) {
                throw new ForbiddenException(
                    'Du får inte ändra roller över din egen administrativa nivå',
                );
            }

            $role->setName($command->name);
            $role->setDescription($command->description);
            $role->setAdminLevel($command->adminLevel);
            $role->setCreatedAt($command->createdAt);
            $role->setUpdatedAt(new DateTimeValue('now'));

            $this->repository->save($role);

            // Ersätt rollens befintliga behörigheter
            $this->repository->deletePermissions($role->getId());

            $this->repository->savePermissions(
                $role->getId(),
                $command->permissions,
            );

            $this->repository->commit();

            return RoleDTO::fromRole($role)
                ->withPermissions($command->permissions);
        } catch (Throwable $e) {
            $this->repository->rollBack();
            throw $e;
        }
    }
}
