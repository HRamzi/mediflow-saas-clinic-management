<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }
}