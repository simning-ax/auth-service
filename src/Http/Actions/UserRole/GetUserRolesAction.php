<?php

declare(strict_types=1);

namespace App\Http\Actions\UserRole;

use App\Application\Handlers\UserRole\GetUserRolesHandler;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\UserId;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;

class GetUserRolesAction extends UserRoleAction {
    public function __construct(
        LoggerInterface $logger,
        private GetUserRolesHandler $handler,
    ) {
        parent::__construct($logger);
    }

    protected function action() : Response {
        $id = $this->request->getAttribute('id');
        $userId = new UserId($id);

        $currentUser = $this->getCurrentUser();

        if (!$currentUser || (
            $currentUser->getUserId()->toString() !== $userId->toString()
                && !$currentUser->hasPermission(Permission::USER_ROLE_READ)
        )
        ) {
            throw new ForbiddenException('Saknar behörighet att läsa användarens roller', );
        }

        $rolesDTO = $this->handler->getRoles($userId);

        return $this->respondWithData($rolesDTO);
    }
}
