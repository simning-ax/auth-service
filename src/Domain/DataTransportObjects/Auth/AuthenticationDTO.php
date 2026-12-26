<?php

declare(strict_types=1);

namespace App\Domain\DataTransportObjects\Auth;

use App\Domain\DataTransportObjects\User\UserDTO;
use JsonSerializable;

class AuthenticationDTO implements JsonSerializable {
    public function __construct(
        private string $accessToken,
        private string $refreshToken,
        private UserDTO $user,
    ) {
    }

    public function getRefreshToken() : string {
        return $this->refreshToken;
    }

    /**
     * @return array<string ,mixed>
     */
    public function jsonSerialize() : array {
        return [
            'accessToken' => $this->accessToken,
            'user' => $this->user,
        ];
    }
}
