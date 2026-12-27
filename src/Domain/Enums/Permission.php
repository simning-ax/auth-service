<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum Permission : string {
    // Users
    case USER_CREATE = 'users.create';
    case USER_READ = 'users.read';
    case USER_UPDATE = 'users.update';
    case USER_DELETE = 'users.delete';
    case USER_DELETE_PERMANENT = 'users.delete.permanent';

    // Roles
    case ROLE_CREATE = 'roles.create';
    case ROLE_READ = 'roles.read';
    case ROLE_UPDATE = 'roles.update';
    case ROLE_DELETE = 'roles.delete';

    // UserRoles
    case USER_ROLE_CREATE = 'userroles.create';
    case USER_ROLE_READ = 'userroles.read';
    case USER_ROLE_DELETE = 'userroles.delete';

    // Time
    case TIME_ADD_ENTRY = 'time.addentry';
    case TIME_VIEW = 'time.view';
    case TIME_UPDATE = 'time.update';
    case TIME_DELETE = 'time.delete';
    case TIME_APPROVE = 'time.approve';
    case TIME_EXPORT = 'time.export';

}
