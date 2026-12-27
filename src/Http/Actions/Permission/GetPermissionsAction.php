<?php

declare(strict_types=1);

namespace App\Http\Actions\Permission;

use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Http\Actions\Action;
use Psr\Http\Message\ResponseInterface as Response;

class GetPermissionsAction extends Action {
    protected function action() : Response {
        $currentUser = $this->getCurrentUser();

        if (!$currentUser->hasPermission(Permission::ROLE_READ)) {
            throw new ForbiddenException('Saknar behörighet att läsa behörigheter', );
        }

        $permissions = array_map(
            static fn (Permission $permission) : array => [
                'name' => $permission->name,
                'value' => $permission->value,
            ],
            Permission::cases(),
        );

        return $this->respondWithData($permissions);
    }
}
