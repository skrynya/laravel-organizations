<?php

namespace Skrynya\Laravel\Organizations\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\ActiveOrganization;
use Skrynya\Laravel\Organizations\OrganizationAccess;
use Symfony\Component\HttpFoundation\Response;

final class RequireOrganizationPermission
{
    public function __construct(private readonly ActiveOrganization $active, private readonly OrganizationAccess $access) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $guard = config('organizations.guard');
        $user = $request->user($guard);
        $organization = $this->active->current();

        abort_unless($user instanceof Model, 401);
        abort_unless($organization && $this->access->isMember($user, $organization), 404);
        abort_unless($this->access->allows($user, $organization, $permission, $guard), 403);

        return $next($request);
    }
}
