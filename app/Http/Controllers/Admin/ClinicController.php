<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateClinicRequest;
use App\Http\Resources\Admin\ClinicResource;
use App\Models\Clinic;
use App\Services\ClinicService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Clinic admin endpoints: list, show and update the clinics
 * of the authenticated user's tenant.
 *
 * Tenant isolation comes from TenantScope on the Clinic model;
 * role rules live in ClinicPolicy.
 */
class ClinicController extends Controller
{
    use AuthorizesRequests;

    /**
     * Create a new ClinicController instance.
     *
     * @param ClinicService $clinicService Service responsible for clinic operations.
     */
    public function __construct(
        private ClinicService $clinicService
    ) {}

    /**
     * List the clinics of the authenticated user's tenant.
     *
     * Authorization:
     * - Requires the user to pass the ClinicPolicy::viewAny check
     *   (every staff member of the tenant).
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Clinic::class);

        $clinics = $this->clinicService->getAll();

        return response()->json([
            'success' => true,
            'data'    => ClinicResource::collection($clinics),
            'message' => 'Clinics retrieved successfully.',
        ]);
    }

    /**
     * Show one clinic of the authenticated user's tenant.
     *
     * Another tenant's clinic, or an unknown id, gives a 404
     * (TenantScope + findOrFail in the repository).
     *
     * Authorization:
     * - Requires the user to pass the ClinicPolicy::view check.
     *
     * @param string $id The clinic's UUID.
     *
     * @return JsonResponse
     */
    public function show(string $id): JsonResponse
    {
        $clinic = $this->clinicService->getById($id);

        $this->authorize('view', $clinic);

        return response()->json([
            'success' => true,
            'data'    => new ClinicResource($clinic),
            'message' => 'Clinic retrieved successfully.',
        ]);
    }

    /**
     * Update one clinic of the authenticated user's tenant.
     *
     * The request is validated by UpdateClinicRequest before this method runs.
     * Another tenant's clinic, or an unknown id, gives a 404.
     *
     * Authorization:
     * - Requires the user to pass the ClinicPolicy::update check (owner only).
     *
     * @param UpdateClinicRequest $request The validated request.
     * @param string              $id      The clinic's UUID.
     *
     * @return JsonResponse
     */
    public function update(UpdateClinicRequest $request, string $id): JsonResponse
    {
        $clinic = $this->clinicService->getById($id);

        $this->authorize('update', $clinic);

        $clinic = $this->clinicService->update(
            $clinic,
            $request->validated(),
            $request->user(),
            $request->ip(),
            $request->userAgent()
        );

        return response()->json([
            'success' => true,
            'data'    => new ClinicResource($clinic),
            'message' => 'Clinic updated successfully.',
        ]);
    }
}
