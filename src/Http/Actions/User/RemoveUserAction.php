<?php

declare(strict_types=1);

namespace App\Http\Actions\User;

use App\Application\Handlers\User\DeleteUserHandler;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\UserId;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;

class RemoveUserAction extends UserAction {
    public function __construct(
        LoggerInterface $logger,
        private DeleteUserHandler $handler,
    ) {
        parent::__construct($logger);
    }

    /**
     * @inheritDoc
     */
    protected function action() : Response {
        $id = $this->request->getAttribute('id');
        $userId = new UserId($id);

        $currentUser = $this->getCurrentUser();

        if ($currentUser->getUserId()->toString() === $id) {
            throw new ForbiddenException('Du får inte radera dig själv permanent', );
        }

        if (!$currentUser->hasPermission(Permission::USER_DELETE_PERMANENT)) {
            throw new ForbiddenException('Saknar behörighet att radera användare permanent', );
        }

        $this->handler->removeUser($userId, $currentUser);

        return $this->response->withStatus(204);
    }
}
