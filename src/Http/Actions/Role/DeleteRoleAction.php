<?php

declare(strict_types=1);

namespace App\Http\Actions\Role;

use App\Application\Handlers\Role\DeleteRoleHandler;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\RoleId;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;

class DeleteRoleAction extends RoleAction {
    public function __construct(LoggerInterface $logger, private DeleteRoleHandler $handler) {
        parent::__construct($logger);
    }

    /**
     * @inheritDoc
     */
    protected function action() : Response {
        $id = $this->request->getAttribute('id');
        $roleId = new RoleId($id);

        $currentUser = $this->getCurrentUser();

        if (!$currentUser || !$currentUser->hasPermission(Permission::ROLE_DELETE)) {
            throw new ForbiddenException('Saknar behörighet att radera roller', );
        }

        $this->handler->handle($roleId, $currentUser);

        return $this->response->withStatus(204);
    }
}
