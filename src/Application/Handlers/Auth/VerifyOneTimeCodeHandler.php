<?php

declare(strict_types=1);

namespace App\Application\Handlers\Auth;

use App\Application\Commands\Auth\VerifyOneTimeCodeCommand;
use App\Application\Services\JwtService;
use App\Application\Services\MailService;
use App\Domain\DataTransportObjects\Auth\AuthenticationDTO;
use App\Domain\DataTransportObjects\User\UserDTO;
use App\Domain\Entities\Role;
use App\Domain\Exception\ValidationException;
use App\Domain\Repositories\OneTimeCodeRepository;
use App\Domain\Repositories\RoleRepository;
use App\Domain\Repositories\UserRepository;
use App\Domain\Repositories\UserRoleRepository;

class VerifyOneTimeCodeHandler extends OneTimeCodeHandler {
    public function __construct(
        UserRepository $userRepository,
        OneTimeCodeRepository $oneTimeCodeRepository,
        MailService $mailService,
        private UserRoleRepository $userRoleRepository,
        private JwtService $jwtService,
        private RoleRepository $roleRepository,
    ) {
        parent::__construct($userRepository, $oneTimeCodeRepository, $mailService);
    }

    public function handle(VerifyOneTimeCodeCommand $command) : AuthenticationDTO {
        $user = $this->userRepository->getByEmail($command->email);

        if ($user === null) {
            throw new ValidationException('Ogiltig kod', ['User not found', $command->email->toString()]);
        }

        $oneTimeCode = $this->oneTimeCodeRepository
            ->getActiveCodeByUserId($user->getId());

        if ($oneTimeCode->isConsumed()) {
            throw new ValidationException('Koden har redan använts', );
        }

        if ($oneTimeCode->isExpired()) {
            throw new ValidationException('Koden har gått ut', );
        }

        $hash = hash(
            'sha256',
            $command->code,
        );

        if ($hash !== $oneTimeCode->getCodeHash()) {
            throw new ValidationException('Ogiltig kod');
        }

        $oneTimeCode->consume();

        $this->oneTimeCodeRepository->save($oneTimeCode);

        $roles = $this->userRoleRepository->getRoles($user->getId());

        $permissions = [];
        foreach ($roles as $role) {
            $permissions = array_merge(
                $permissions,
                $this->roleRepository->getPermissions($role->getId()),
            );
        }

        $permissions = array_values(array_unique($permissions));
        $accessToken = $this->jwtService->createAccessToken(
            $user,
            $roles,
        );
        $refreshToken = $this->jwtService->createRefreshToken($user);

        return new AuthenticationDTO(
            $accessToken,
            $refreshToken,
            UserDTO::fromUser($user)->withRoles(
                array_map(
                    static fn (Role $role) : string => $role->getName(),
                    $roles,
                ),
            )->withPermissions($permissions),
        );
    }
}
