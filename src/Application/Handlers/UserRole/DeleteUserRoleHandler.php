<?php

declare(strict_types=1);

namespace App\Application\Handlers\UserRole;

use App\Application\Clients\GroupService\GroupServiceClient;
use App\Application\Commands\UserRole\UserRoleCommand;
use App\Application\Security\CurrentUser;
use App\Domain\Entities\Role;
use App\Domain\Entities\UserRole;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Repositories\RoleRepository;
use App\Domain\Repositories\UserRepository;
use App\Domain\Repositories\UserRoleRepository;
use App\Domain\ValueObjects\RoleId;
use App\Domain\ValueObjects\UserId;
use Throwable;

class DeleteUserRoleHandler extends UserRoleHandler {
    public function __construct(
        UserRoleRepository $repository,
        UserRepository $userRepository,
        RoleRepository $roleRepository,
        private GroupServiceClient $groupServiceClient,
    ) {
        parent::__construct(
            $repository,
            $userRepository,
            $roleRepository,
        );
    }

    public function handle(UserRoleCommand $command, CurrentUser $currentUser) : void {
        $this->repository->beginTransaction();

        try {
            $this->deleteRole($command, $currentUser);

            $this->repository->commit();
        } catch (Throwable $e) {
            $this->repository->rollBack();

            throw $e;
        }
    }

    private function deleteRole(UserRoleCommand $command, CurrentUser $currentUser) : void {
        $userId = new UserId($command->userId);
        $roleId = new RoleId($command->roleId);

        $user = $this->userRepository->getById($userId);
        $role = $this->roleRepository->getById($roleId);

        // Kontrollera att användaren får hantera rollen
        if (!$currentUser->canManageRole($role->getAdminLevel(), $userId)) {
            throw new ForbiddenException('Du får inte ta bort rollen på grund av administrativa begränsningar', );
        }

        $userRole = new UserRole(
            $userId,
            $roleId,
        );

        $this->repository->delete($userRole);

        if ($role->isLeader()) {
            $this->groupServiceClient->syncLeader(
                $user->getId(),
                $user->getFirstName(),
                $user->getLastName(),
                false,
            );
        }
    }

    /**
     * @param string[]|null $roleIdsToRemove
     */
    public function deleteAll(
        UserId $userId,
        CurrentUser $currentUser,
        ?array $roleIdsToRemove = null,
    ) : void {
        if ($roleIdsToRemove === null) {
            $roles = $this->repository->getRoles($userId);

            $roleIdsToRemove = array_map(
                static fn (Role $role) : string => $role->getId()->toString(),
                $roles,
            );
        }

        foreach ($roleIdsToRemove as $roleId) {
            $this->deleteRole(
                new UserRoleCommand(
                    $userId->toString(),
                    $roleId,
                ),
                $currentUser,
            );
        }
    }
}
