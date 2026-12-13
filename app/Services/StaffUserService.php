<?php

namespace App\Services;

use App\Models\StaffUser;
use App\Repositories\StaffUserRepository;
use Illuminate\Support\Collection;

/**
 * Handles staff user business logic.
 *
 * Responsibilities:
 * - Retrieve staff users belonging to a tenant.
 * - Unlock deactivated staff user accounts.
 */
class StaffUserService
{
    /**
     * Create a new StaffUserService instance.
     *
     * @param StaffUserRepository $staffUserRepository Repository used to access staff user data.
     */
    public function __construct(
        private StaffUserRepository $staffUserRepository,
    ) {}

    /**
     * Retrieve all staff users for the authenticated user's tenant.
     *
     * @param StaffUser $authUser The authenticated staff user.
     *
     * @return Collection<int, StaffUser>
     */
    public function getAll(StaffUser $authUser): Collection
    {
        return $this->staffUserRepository->getAll(
            $authUser->tenant_id
        );
    }

    /**
     * Get a staff user by id, within the logged-in user's tenant.
     *
     * @param string $staffUserId The staff user's id.
     *
     * @return StaffUser
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If not found in the tenant (404).
     */
    public function getById(string $staffUserId): StaffUser
    {
        return $this->staffUserRepository->getById($staffUserId);
    }

    /**
     * Unlock a staff user account.
     *
     * This method reactivates a previously locked or
     * deactivated account by setting the is_active flag
     * back to true.
     *
     * @param StaffUser $staffUser The staff user to unlock.
     *
     * @return void
     */
    public function unlock(StaffUser $staffUser): void
    {
        $staffUser->update([
            'is_active' => true,
        ]);
    }
}
