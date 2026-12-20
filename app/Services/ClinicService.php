<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\StaffUser;
use App\Repositories\ClinicRepository;
use Illuminate\Support\Collection;

/**
 * Business logic for clinics.
 */
class ClinicService
{
    /**
     * Create a new ClinicService instance.
     *
     * @param ClinicRepository $clinicRepository Data access for clinics.
     * @param AuditLogService  $auditLogService  Records changes in the audit log.
     */
    public function __construct(
        private ClinicRepository $clinicRepository,
        private AuditLogService $auditLogService
    ) {}

    /**
     * Get all clinics of the authenticated user's tenant.
     *
     * @return Collection<int, Clinic>
     */
    public function getAll(): Collection
    {
        return $this->clinicRepository->getAll();
    }

    /**
     * Get one clinic of the authenticated user's tenant.
     *
     * @param string $id The clinic's UUID.
     *
     * @return Clinic
     */
    public function getById(string $id): Clinic
    {
        return $this->clinicRepository->getById($id);
    }

    /**
     * Update a clinic and record the change in the audit log.
     *
     * @param Clinic      $clinic     The clinic to update.
     * @param array       $changes    The validated changes, column => new value.
     * @param StaffUser   $actor      The staff user making the change.
     * @param string|null $ipAddress  The request's IP address, for the audit log.
     * @param string|null $deviceInfo The request's user agent, for the audit log.
     *
     * @return Clinic The updated clinic.
     */
    public function update(Clinic $clinic, array $changes, StaffUser $actor, ?string $ipAddress = null, ?string $deviceInfo = null): Clinic
    {
        // 1. Keep the old values of the fields being changed, before they're overwritten.
        $originalValues = $clinic->only(array_keys($changes));

        // 2. Save the changes.
        $clinic = $this->clinicRepository->update($clinic, $changes);

        // 3. Record who changed what, with the old and the new values.
        $this->auditLogService->create([
            'tenant_id'      => $actor->tenant_id,
            'user_id'        => $actor->id,
            'clinic_id'      => $clinic->id,
            'log_type'       => 'admin_change',
            'entity_type'    => Clinic::class,
            'entity_id'      => $clinic->id,
            'action'         => 'update_clinic',
            'original_value' => $originalValues,
            'new_value'      => $changes,
            'ip_address'     => $ipAddress,
            'device_info'    => $deviceInfo,
        ]);

        return $clinic;
    }
}