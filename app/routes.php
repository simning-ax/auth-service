<?php

declare(strict_types=1);

use App\Application\Middleware\AuthMiddleware;
use App\Http\Actions\Auth\LogoutAction;
use App\Http\Actions\Auth\RefreshAccessTokenAction;
use App\Http\Actions\Auth\RequestOneTimeCodeAction;
use App\Http\Actions\Auth\VerifyOneTimeCodeAction;
use App\Http\Actions\Health\ShowHealthAction;
use App\Http\Actions\Permission\GetPermissionsAction;
use App\Http\Actions\Role\CreateRoleAction;
use App\Http\Actions\Role\DeleteRoleAction;
use App\Http\Actions\Role\GetAllRolesAction;
use App\Http\Actions\Role\GetRoleAction;
use App\Http\Actions\Role\UpdateRoleAction;
use App\Http\Actions\User\CreateUserAction;
use App\Http\Actions\User\GetAllUsersAction;
use App\Http\Actions\User\GetUserAction;
use App\Http\Actions\User\RemoveUserAction;
use App\Http\Actions\User\SoftDeleteUserAction;
use App\Http\Actions\User\UpdateUserAction;
use App\Http\Actions\UserRole\CreateUserRoleAction;
use App\Http\Actions\UserRole\DeleteUserRoleAction;
use App\Http\Actions\UserRole\GetRoleUsersAction;
use App\Http\Actions\UserRole\GetUserRolesAction;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) : void {
    $app->get('/health', ShowHealthAction::class);

    // Authentication routes
    $app->post('/auth/login', RequestOneTimeCodeAction::class);
    $app->post('/auth/verify', VerifyOneTimeCodeAction::class);
    $app->post('/auth/refresh', RefreshAccessTokenAction::class);
    $app->delete('/auth/refresh', LogoutAction::class);

    // Skyddade endpoints
    $app->group('', function (RouteCollectorProxy $group) : void {
        $group->post('/users', CreateUserAction::class);
        $group->get('/users', GetAllUsersAction::class);
        $group->get('/users/{id}', GetUserAction::class);
        $group->put('/users/{id}', UpdateUserAction::class);
        $group->delete('/users/{id}', SoftDeleteUserAction::class);
        $group->delete('/users/{id}/permanent', RemoveUserAction::class);
        $group->post('/roles', CreateRoleAction::class);
        $group->get('/roles', GetAllRolesAction::class);
        $group->get('/roles/{id}', GetRoleAction::class);
        $group->put('/roles/{id}', UpdateRoleAction::class);
        $group->delete('/roles/{id}', DeleteRoleAction::class);
        $group->get('/permissions', GetPermissionsAction::class);

        $group->post('/users/{id}/roles', CreateUserRoleAction::class);
        $group->get('/users/{id}/roles', GetUserRolesAction::class);
        $group->delete('/users/{id}/roles/{roleId}', DeleteUserRoleAction::class);
        $group->get('/roles/{id}/users', GetRoleUsersAction::class);
    })->add(AuthMiddleware::class);

};
