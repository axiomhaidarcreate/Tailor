<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\OrganizationMember;
use Illuminate\Support\Facades\Auth;

/**
 * Singleton that holds the active tenant's organization_id for the current request.
 * Injected by the SetActiveTenant middleware, with safe session fallback for Livewire updates.
 */
class TenantContext
{
    private ?int $organizationId = null;
    private ?Organization $organization = null;

    public function setOrganization(Organization $organization): void
    {
        $this->organization   = $organization;
        $this->organizationId = $organization->id;
    }

    public function getOrganizationId(): ?int
    {
        if ($this->organizationId === null) {
            $this->resolveFromSession();
        }

        return $this->organizationId;
    }

    public function getOrganization(): ?Organization
    {
        if ($this->organization === null) {
            $this->resolveFromSession();
        }

        return $this->organization;
    }

    private function resolveFromSession(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $sessionOrgId = request()->hasSession() ? request()->session()->get('active_organization_id') : null;

        if ($user->isSuperAdmin()) {
            $orgId = $sessionOrgId ?: Organization::withoutGlobalScopes()->orderBy('id')->value('id');
            if ($orgId && ($org = Organization::withoutGlobalScopes()->find($orgId))) {
                $this->setOrganization($org);
            }
            return;
        }

        if ($sessionOrgId && $user->belongsToOrganization((int) $sessionOrgId)) {
            $org = Organization::withoutGlobalScopes()->find((int) $sessionOrgId);
            if ($org) {
                $this->setOrganization($org);
                return;
            }
        }

        $member = OrganizationMember::where('user_id', $user->id)->first();
        if ($member && ($org = Organization::withoutGlobalScopes()->find($member->organization_id))) {
            $this->setOrganization($org);
        }
    }

    public function clear(): void
    {
        $this->organization   = null;
        $this->organizationId = null;
    }

    public function isSet(): bool
    {
        return $this->getOrganizationId() !== null;
    }
}
