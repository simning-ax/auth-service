<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Role;
use App\Domain\ValueObjects\RoleId;

interface RoleRepository {
    public function beginTransaction() : void;

    public function commit() : void;

    public function rollBack() : void;

    public function save(Role $role) : void;

    /**
     * @return string[]
     */
    public function getPermissions(RoleId $roleId) : array;

    /**
     * @param string[] $permissions
     */
    public function savePermissions(RoleId $roleId, array $permissions) : void;

    public function deletePermissions(RoleId $roleId) : void;

    /**
     * @return Role[]
     */
    public function getAll() : array;

    public function getById(RoleId $id) : Role;

    public function delete(RoleId $id) : void;
}
