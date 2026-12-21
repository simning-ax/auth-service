<?php

declare(strict_types=1);

namespace App\Http\Actions\User;

use App\Application\Handlers\User\DeleteUserHandler;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\ValueObjects\UserId;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;

class SoftDeleteUserAction extends UserAction {
    public function __construct(LoggerInterface $logger, private DeleteUserHandler $handler) {
        parent::__construct($logger);
    }

    /**
     * @inheritDoc
     */
    protected function action() : Response {
        $id = $this->request->getAttribute('id');
        $userId = new UserId($id);

        $id = $this->request->getAttribute('id');

        $currentUser = $this->getCurrentUser();

        if ($currentUser->getUserId()->toString() === $id) {
            throw new ForbiddenException(                'Du får inte avaktivera dig själv',            );
        }

        if (!$currentUser->hasPermission(Permission::USER_DELETE)) {
            throw new ForbiddenException(                'Saknar behörighet att avaktivera användare',            );
        }
        $this->handler->softDelete($userId);

        return $this->response->withStatus(204);
    }
}
