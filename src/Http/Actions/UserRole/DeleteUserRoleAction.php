<?php

declare(strict_types=1);

namespace App\Http\Actions\UserRole;

use App\Application\Commands\UserRole\UserRoleCommand;
use App\Application\Handlers\UserRole\DeleteUserRoleHandler;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;

class DeleteUserRoleAction extends UserRoleAction {
    public function __construct(
        LoggerInterface $logger,
        private DeleteUserRoleHandler $handler,
    ) {
        parent::__construct($logger);
    }

    protected function action() : Response {
        $id = $this->request->getAttribute('id');
        $roleId = $this->request->getAttribute('roleId');

        $currentUser = $this->getCurrentUser();

        if (!$currentUser) {
            throw new ForbiddenException('Saknar behörighet att ta bort användarroller', );
        }

        if ($currentUser->getUserId()->toString() === $id) {
            throw new ForbiddenException('Du får inte ta bort dina egna roller', );
        }

        if (!$currentUser->hasPermission(Permission::USER_ROLE_DELETE)) {
            throw new ForbiddenException('Saknar behörighet att ta bort användarroller', );
        }

        $command = UserRoleCommand::fromRequest([
            'userId' => $id,
            'roleId' => $roleId,
        ]);

        $this->handler->handle(
            $command,
            $currentUser,
        );

        return $this->respondWithData(null, 204);
    }
}
