<?php

declare(strict_types=1);

namespace App\Application\Security;

use App\Domain\Entities\Role;
use App\Domain\Repositories\UserRepository;
use App\Domain\Repositories\UserRoleRepository;
use App\Domain\ValueObjects\UserId;

class CurrentUserProvider {
    public function __construct(
        private UserRepository $userRepository,
        private UserRoleRepository $userRoleRepository,
    ) {
    }

    /**
     * @param array<string> $permissions
     */
    public function createCurrentUser(
        UserId $userId,
        array $permissions,
    ) : CurrentUser {
        $user = $this->userRepository->getById($userId);

        $roles = $this->userRoleRepository->getRoles($user->getId());

        $roleNames = array_map(
            static fn (Role $role) : string => $role->getName(),
            $roles,
        );

        $maxAdminLevel = 0;

        foreach ($roles as $role) {
            $maxAdminLevel = max($maxAdminLevel, $role->getAdminLevel());
        }

        return new CurrentUser(
            $user->getId(),
            $roleNames,
            $permissions,
            $maxAdminLevel,
        );
    }
}
