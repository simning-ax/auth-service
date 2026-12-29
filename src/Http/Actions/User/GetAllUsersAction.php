<?php

declare(strict_types=1);

namespace App\Http\Actions\User;

use App\Application\Handlers\User\GetUserHandler;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;

class GetAllUsersAction extends UserAction {
    public function __construct(LoggerInterface $logger, private GetUserHandler $handler) {
        parent::__construct($logger);
    }

    /**
     * @inheritDoc
     */
    protected function action() : Response {
        $currentUser = $this->getCurrentUser();

        if (!$currentUser || !$currentUser->hasPermission(Permission::USER_READ)) {
            throw new ForbiddenException('Saknar behörighet att lista användare', );
        }

        $userDTOs = $this->handler->getAll();

        return $this->respondWithData($userDTOs);
    }
}
