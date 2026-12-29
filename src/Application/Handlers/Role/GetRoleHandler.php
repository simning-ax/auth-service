<?php

declare(strict_types=1);

namespace App\Application\Handlers\Role;

use App\Domain\DataTransportObjects\Role\RoleDTO;
use App\Domain\ValueObjects\RoleId;

class GetRoleHandler extends RoleHandler {
    /**
     * @return RoleDTO[]
     */
    public function getAll() : array {
        $roles = $this->repository->getAll();

        $roleDTOs = [];

        foreach ($roles as $role) {
            $permissions = $this->repository->getPermissions(
                $role->getId(),
            );

            $roleDTOs[] = RoleDTO::fromRole($role)
                ->withPermissions($permissions);
        }

        return $roleDTOs;
    }

    public function getById(RoleId $id) : RoleDTO {
        $role = $this->repository->getById($id);

        $permissions = $this->repository->getPermissions(
            $role->getId(),
        );

        return RoleDTO::fromRole($role)
            ->withPermissions($permissions);
    }
}
