<?php

namespace Skrynya\Laravel\Organizations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;

final class OrganizationAccess
{
    public function isMember(Model $user, Organization $organization): bool
    {
        $userModel = Configuration::userModel();

        return $user instanceof $userModel && $user->exists && $organization->exists
            && DB::table('organization_user')
                ->where('organization_id', $organization->getKey())
                ->where('user_id', $user->getKey())
                ->exists();
    }

    public function allows(Model $user, Organization $organization, string $permission, string $guard = 'web'): bool
    {
        if (! $this->isMember($user, $organization)) {
            return false;
        }

        $direct = DB::table('organization_permission_user as assignment')
            ->join('organization_permissions as permission', 'permission.id', '=', 'assignment.permission_id')
            ->where('assignment.organization_id', $organization->getKey())
            ->where('assignment.user_id', $user->getKey())
            ->where('permission.name', $permission)
            ->where('permission.guard_name', $guard)
            ->exists();

        return $direct || DB::table('organization_role_user as assignment')
            ->join('organization_roles as role', 'role.id', '=', 'assignment.organization_role_id')
            ->join('organization_role_permission as grant', 'grant.organization_role_id', '=', 'role.id')
            ->join('organization_permissions as permission', 'permission.id', '=', 'grant.permission_id')
            ->where('assignment.organization_id', $organization->getKey())
            ->where('assignment.user_id', $user->getKey())
            ->where('role.organization_id', $organization->getKey())
            ->where('role.guard_name', $guard)
            ->where('permission.name', $permission)
            ->where('permission.guard_name', $guard)
            ->exists();
    }
}
