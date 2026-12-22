<?php

namespace Skrynya\Laravel\Organizations\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\ActiveOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\OrganizationAccess;
use Symfony\Component\HttpFoundation\Response;

final class RequireOrganization
{
    public function __construct(private readonly ActiveOrganization $active, private readonly OrganizationAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->active->clear();
        $user = $request->user(config('organizations.guard'));
        abort_unless($user instanceof Model, 401);

        $value = $request->route(config('organizations.route_parameter'));
        $organization = $value instanceof Organization ? $value : (
            is_scalar($value) && preg_match('/^[0-9]{1,18}$/D', (string) $value)
                ? Organization::query()->find($value) : null
        );
        abort_unless($organization && $this->access->isMember($user, $organization), 404);

        try {
            $this->active->select($user, $organization);

            return $next($request);
        } finally {
            $this->active->clear();
        }
    }
}
