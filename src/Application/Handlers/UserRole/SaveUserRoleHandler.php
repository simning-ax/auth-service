<?php

declare(strict_types=1);

namespace App\Application\Handlers\UserRole;

use App\Application\Clients\GroupService\GroupServiceClient;
use App\Application\Commands\UserRole\UserRoleCommand;
use App\Application\Security\CurrentUser;
use App\Domain\Entities\UserRole;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Repositories\RoleRepository;
use App\Domain\Repositories\UserRepository;
use App\Domain\Repositories\UserRoleRepository;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use Throwable;

class SaveUserRoleHandler extends UserRoleHandler {
    public function __construct(
        UserRoleRepository $repository,
        UserRepository $userRepository,
        RoleRepository $roleRepository,
        private GroupServiceClient $groupServiceClient,
    ) {
        parent::__construct($repository, $userRepository, $roleRepository);
    }

    public function handle(UserRoleCommand $command, CurrentUser $currentUser) : void {
        $this->repository->beginTransaction();
        try {
            $this->saveRole($command, $currentUser);

            $this->repository->commit();
        } catch (Throwable $e) {
            $this->repository->rollBack();
            throw $e;
        }
    }

    private function saveRole(
        UserRoleCommand $command,
        CurrentUser $currentUser,
    ) : void {
        $userId = new UserId($command->userId);
        $roleId = new RoleId($command->roleId);

        // Kontrollera att användaren och rollen finns
        $user = $this->userRepository->getById($userId);
        $role = $this->roleRepository->getById($roleId);

        // Kontrollera att den aktuella användaren får tilldela rollen
        if (!$currentUser->canManageRole($role->getAdminLevel(), $userId)) {
            throw new ForbiddenException('Du får inte tilldela rollen på grund av administrativa begränsningar', );
        }

        $userRole = new UserRole(
            $userId,
            $roleId,
        );

        $this->repository->save($userRole);

        if ($role->isLeader()) {
            $this->groupServiceClient->syncLeader(
                $user->getId(),
                $user->getFirstName(),
                $user->getLastName(),
                true,
            );
        }
    }

    /**
     * @param string[] $roleIdsToAdd
     */
    public function saveAll(
        UserId $userId,
        array $roleIdsToAdd,
        CurrentUser $currentUser,
    ) : void {
        foreach ($roleIdsToAdd as $roleId) {
            $command = new UserRoleCommand($userId->toString(), $roleId);
            $this->saveRole($command, $currentUser);
        }
    }
}
