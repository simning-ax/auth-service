<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum Permission : string {
    case CREATE = 'users.create';
    case READ = 'users.read';
    case DELETE = 'users.delete';
}
