<?php

declare(strict_types=1);

namespace App\Application\Handlers\User;

use App\Application\Commands\User\UpdateUserCommand;
use App\Application\Handlers\UserRole\DeleteUserRoleHandler;
use App\Application\Handlers\UserRole\SaveUserRoleHandler;
use App\Application\Security\CurrentUser;
use App\Domain\DataTransportObjects\User\UserDTO;
use App\Domain\Entities\Role;
use App\Domain\Enums\Permission;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\UserAlreadyExistsException;
use App\Domain\Repositories\UserRepository;
use App\Domain\Repositories\UserRoleRepository;
use App\Domain\ValueObjects\DateTimeValue;
use App\Domain\ValueObjects\Email;
use Throwable;

class UpdateUserHandler extends UserHandler {
    public function __construct(
        UserRepository $repository,
        private UserRoleRepository $userRoleRepository,
        private SaveUserRoleHandler $saveUserRoleHandler,
        private DeleteUserRoleHandler $deleteUserRoleHandler,
    ) {
        parent::__construct($repository);
    }

    public function handle(UpdateUserCommand $command, CurrentUser $currentUser) : UserDTO {
        $this->repository->beginTransaction();

        try {
            if ($this->repository->emailExistsWithOtherUser($command->email, $command->id)) {
                throw new UserAlreadyExistsException('Användaren finns redan');
            }

            $user = $this->repository->getById($command->id);

            $currentRoles = $this->userRoleRepository->getRoles(
                $user->getId(),
            );

            $currentRoleIds = array_map(
                static fn (Role $role) => $role->getId()->toString(),
                $currentRoles,
            );

            $rolesToAdd = array_diff(
                $command->roles,
                $currentRoleIds,
            );

            $rolesToRemove = array_diff(
                $currentRoleIds,
                $command->roles,
            );

            // Kontrollera behörighet vid rollförändringar
            if ($rolesToAdd !== [] || $rolesToRemove !== []) {
                $isOwnUser = $currentUser->getUserId()->toString() === $user->getId()->toString();

                if ($isOwnUser && $currentUser->getMaxAdminLevel() < 100) {
                    throw new ForbiddenException('Du får inte ändra dina egna roller', );
                }

                if ($rolesToAdd !== []
                    && !$currentUser->hasPermission(Permission::USER_ROLE_CREATE)
                ) {
                    throw new ForbiddenException('Saknar behörighet att tilldela roller', );
                }

                if ($rolesToRemove !== []
                    && !$currentUser->hasPermission(Permission::USER_ROLE_DELETE)
                ) {
                    throw new ForbiddenException('Saknar behörighet att ta bort roller', );
                }
            }

            $user->setEmail(Email::fromString($command->email));
            $user->setFirstName($command->firstName);
            $user->setLastName($command->lastName);
            $user->setUpdatedAt(new DateTimeValue('now'));

            $this->repository->save($user);

            $this->deleteUserRoleHandler->deleteAll(
                $user->getId(),
                $currentUser,
                $rolesToRemove,
            );

            $this->saveUserRoleHandler->saveAll(
                $user->getId(),
                $rolesToAdd,
                $currentUser,
            );

            $this->repository->commit();

            return UserDTO::fromUser($user)->withRoles($command->roles);
        } catch (Throwable $e) {
            $this->repository->rollBack();
            throw $e;
        }
    }
}
