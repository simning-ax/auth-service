<?php

declare(strict_types=1);

namespace App\Http\Actions\Role;

use App\Application\Handlers\Role\GetRoleHandler;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\RoleId;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;

class GetRoleAction extends RoleAction {
    public function __construct(
        LoggerInterface $logger,
        private GetRoleHandler $handler,
    ) {
        parent::__construct($logger);
    }

    protected function action() : Response {
        $id = $this->request->getAttribute('id');

        $currentUser = $this->getCurrentUser();

        if (!$currentUser->hasPermission(Permission::ROLE_READ)) {
            throw new ForbiddenException('Saknar behörighet att läsa rollen', );
        }

        $roleDTO = $this->handler->getById(new RoleId($id));

        return $this->respondWithData($roleDTO);
    }
}
