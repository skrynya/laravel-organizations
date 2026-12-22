<?php

namespace Skrynya\Laravel\Organizations;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ActiveOrganization
{
    private ?Organization $organization = null;

    public function __construct(private readonly OrganizationAccess $access) {}

    public function select(Model $user, Organization $organization): void
    {
        $this->clear();

        if (! $this->access->isMember($user, $organization)) {
            throw new AuthorizationException('Not a member of this organization.');
        }

        $this->organization = $organization;
    }

    public function current(): ?Organization
    {
        return $this->organization;
    }

    public function clear(): void
    {
        $this->organization = null;
    }
}
