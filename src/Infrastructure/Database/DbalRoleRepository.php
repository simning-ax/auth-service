<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use App\Domain\Entities\Role;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\RoleAlreadyExistsException;
use App\Domain\Exception\RoleInUseException;
use App\Domain\Repositories\RoleRepository;
use App\Domain\ValueObjects\RoleId;
use Doctrine\DBAL\Exception;

class DbalRoleRepository extends AbstractDbRepository implements RoleRepository {
    private const TABLE = 'roles';

    /**
     * @throws RoleAlreadyExistsException
     */
    public function save(Role $role) : void {
        try {
            if ($role->getUpdatedAt() !== null) {
                $this->connection->update(self::TABLE, $role->asDBRow(), ['id' => $role->getId()->toString()]);
            } else {
                $this->connection->insert(self::TABLE, $role->asDBRow());
            }

            return;
        } catch (Exception\UniqueConstraintViolationException $e) {
            throw new RoleAlreadyExistsException('Rollen finns redan');
        }
    }

    public function deletePermissions(RoleId $roleId) : void {
        $this->connection->delete(
            'role_permissions',
            ['role_id' => $roleId->toString()],
        );
    }

    /**
     * @return string[]
     */
    public function getPermissions(RoleId $roleId) : array {
        return $this->connection->fetchFirstColumn(
            'SELECT permission
         FROM role_permissions
         WHERE role_id = ?
         ORDER BY permission',
            [$roleId->toString()],
        );
    }

    /**
     * @param string[] $permissions
     */
    public function savePermissions(RoleId $roleId, array $permissions) : void {
        foreach ($permissions as $permission) {
            $this->connection->insert('role_permissions', [
                'role_id' => $roleId->toString(),
                'permission' => $permission,
            ]);
        }
    }

    /**
     * @return list<Role>
     * @throws Exception
     */
    public function getAll() : array {
        $rows = $this->connection->executeQuery('SELECT * FROM ' . self::TABLE)
            ->fetchAllAssociative();

        return array_map(fn ($row) => Role::fromDBRow($row), $rows);

    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function getById(RoleId $id) : Role {
        $row = $this->connection->executeQuery('SELECT * FROM ' . self::TABLE . ' WHERE id=:id', ['id' => $id->toString()])
            ->fetchAssociative();

        if ($row === false) {
            throw new NotFoundException('Roll med id ' . $id->toString() . ' hittades inte');
        }

        return Role::fromDBRow($row);
    }

    /**
     * @throws RoleInUseException
     */
    public function delete(RoleId $id) : void {
        try {
            $rows = $this->connection
                ->executeQuery('DELETE FROM ' . self::TABLE . ' WHERE id=:id', ['id' => $id->toString()])
                ->rowCount();

            if ($rows === 0) {
                throw new NotFoundException('Roll med id ' . $id->toString() . ' hittades inte');
            }
        } catch (Exception\ForeignKeyConstraintViolationException $e) {
            throw new RoleInUseException('Kan inte ta bort roll som har användare kopplade till sig');
        }
    }
}
