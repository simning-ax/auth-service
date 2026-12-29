<?php

declare(strict_types=1);

namespace App\Application\Handlers\Role;

use App\Application\Commands\Role\CreateRoleCommand;
use App\Domain\DataTransportObjects\Role\RoleDTO;
use App\Domain\Entities\Role;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\RoleId;

class CreateRoleHandler extends RoleHandler {
    public function handle(CreateRoleCommand $command) : RoleDTO {
        $this->repository->beginTransaction();

        try {
            $role = new Role(
                new RoleId(),
                $command->name,
                $command->description,
                $command->adminLevel,
                new DateTimeValue('now'),
                null,
            );

            $this->repository->save($role);

            $this->repository->savePermissions(
                $role->getId(),
                $command->permissions,
            );

            $this->repository->commit();
        } catch (\Throwable $e) {
            $this->repository->rollBack();
            throw $e;
        }

        return RoleDTO::fromRole($role)
            ->withPermissions($command->permissions);
    }
}
