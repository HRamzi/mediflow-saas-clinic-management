<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Clinic;
use App\Models\StaffUser;
use App\Models\Tenant;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\StaffUserSeeder;
use Database\Seeders\TenantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for the clinic admin endpoints.
 *
 * Covered Scenarios (checklist line in brackets):
 * - The owner lists the clinics of their tenant. [1]
 * - A receptionist lists the clinics of their tenant. [1]
 * - A staff member views one clinic of their tenant. [1]
 * - The owner updates a clinic. [4]
 * - An update writes an audit log with old and new values. [9]
 * - A receptionist cannot update a clinic (403). [5]
 * - Invalid data is refused (422) and nothing is saved. [6]
 * - Validation messages come back in French. [6]
 * - A tenant_id in the request is refused (422). [7]
 * - The list never shows another tenant's clinics. [2]
 * - Another tenant's clinic gives 404. [3]
 * - Updating another tenant's clinic gives 404. [3]
 * - A guest gets 401. [8]
 */
class ClinicAdminTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seed the Benali tenant, its three clinics and its staff before each test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            TenantSeeder::class,
            ClinicSeeder::class,
            StaffUserSeeder::class,
        ]);
    }

    /**
     * The owner sees the three clinics of Clinique Benali.
     */
    public function test_owner_can_list_clinics_of_own_tenant(): void
    {
        // Arrange
        $karim = $this->karim();

        // Act
        $response = $this->actingAsStaff($karim)->getJson('/api/v1/clinics');

        // Assert
        $response->assertOk()->assertJsonCount(3, 'data');
    }

    /**
     * Any staff member, not only the owner, can see the list.
     */
    public function test_receptionist_can_list_clinics_of_own_tenant(): void
    {
        // Arrange
        $samira = $this->samira();

        // Act
        $response = $this->actingAsStaff($samira)->getJson('/api/v1/clinics');

        // Assert
        $response->assertOk()->assertJsonCount(3, 'data');
    }

    /**
     * A staff member can open one clinic of their own tenant.
     */
    public function test_staff_can_view_a_clinic_of_own_tenant(): void
    {
        // Arrange
        $samira = $this->samira();
        $oran   = $this->oranClinic();

        // Act
        $response = $this->actingAsStaff($samira)->getJson("/api/v1/clinics/{$oran->id}");

        // Assert
        $response->assertOk()
            ->assertJsonPath('data.id', $oran->id)
            ->assertJsonPath('data.name', 'Clinique Benali Oran');
    }

    /**
     * The owner changes a clinic's phone number, and it is saved.
     */
    public function test_owner_can_update_a_clinic(): void
    {
        // Arrange
        $karim = $this->karim();
        $oran  = $this->oranClinic();

        // Act
        $response = $this->actingAsStaff($karim)
            ->putJson("/api/v1/clinics/{$oran->id}", ['phone_number' => '+213550009999']);

        // Assert
        $response->assertOk()->assertJsonPath('data.phone_number', '+213550009999');

        $this->assertDatabaseHas('clinics', [
            'id'           => $oran->id,
            'phone_number' => '+213550009999',
        ]);
    }

    /**
     * Every update leaves an audit row: who, what, before and after.
     */
    public function test_update_writes_an_audit_log_with_old_and_new_values(): void
    {
        // Arrange
        $karim    = $this->karim();
        $oran     = $this->oranClinic();
        $oldPhone = $oran->phone_number;

        // Act
        $this->actingAsStaff($karim)
            ->putJson("/api/v1/clinics/{$oran->id}", ['phone_number' => '+213550009999']);

        // Assert
        $log = AuditLog::where('action', 'update_clinic')->first();

        $this->assertNotNull($log);
        $this->assertSame($karim->id, $log->user_id);
        $this->assertSame(Clinic::class, $log->entity_type);
        $this->assertSame($oran->id, $log->entity_id);
        $this->assertSame(['phone_number' => $oldPhone], $log->original_value);
        $this->assertSame(['phone_number' => '+213550009999'], $log->new_value);
    }

    /**
     * A receptionist of the same tenant is refused, and nothing changes.
     */
    public function test_receptionist_cannot_update_a_clinic(): void
    {
        // Arrange
        $samira = $this->samira();
        $oran   = $this->oranClinic();

        // Act
        $response = $this->actingAsStaff($samira)
            ->putJson("/api/v1/clinics/{$oran->id}", ['phone_number' => '+213550009999']);

        // Assert
        $response->assertStatus(403);

        $this->assertDatabaseHas('clinics', [
            'id'           => $oran->id,
            'phone_number' => $oran->phone_number,
        ]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'update_clinic']);
    }

    /**
     * Invalid data is refused before the controller runs, so nothing is saved.
     */
    public function test_update_rejects_invalid_data(): void
    {
        // Arrange
        $karim = $this->karim();
        $oran  = $this->oranClinic();

        // Act
        $response = $this->actingAsStaff($karim)
            ->putJson("/api/v1/clinics/{$oran->id}", ['email' => 'hello']);

        // Assert
        $response->assertStatus(422)->assertJsonValidationErrors('email');

        $this->assertDatabaseHas('clinics', [
            'id'    => $oran->id,
            'email' => $oran->email,
        ]);
    }

    /**
     * A French user gets the validation message in French.
     */
    public function test_validation_messages_are_in_french(): void
    {
        // Arrange
        $karim = $this->karim();
        $oran  = $this->oranClinic();

        // Act
        $response = $this->actingAsStaff($karim)
            ->withHeaders(['Accept-Language' => 'fr'])
            ->putJson("/api/v1/clinics/{$oran->id}", ['email' => 'hello']);

        // Assert
        $response->assertStatus(422)->assertJsonPath(
            'errors.email.0',
            'Le champ adresse e-mail doit être une adresse e-mail valide.'
        );
    }

    /**
     * Nobody can move a clinic to another tenant.
     */
    public function test_update_rejects_a_tenant_id(): void
    {
        // Arrange
        $karim = $this->karim();
        $oran  = $this->oranClinic();

        // Act
        $response = $this->actingAsStaff($karim)
            ->putJson("/api/v1/clinics/{$oran->id}", [
                'tenant_id' => '00000000-0000-0000-0000-000000000000',
            ]);

        // Assert
        $response->assertStatus(422)->assertJsonValidationErrors('tenant_id');

        $this->assertDatabaseHas('clinics', [
            'id'        => $oran->id,
            'tenant_id' => $oran->tenant_id,
        ]);
    }

    /**
     * Another tenant's clinics never appear in the list.
     */
    public function test_list_never_shows_another_tenants_clinics(): void
    {
        // Arrange
        $karim       = $this->karim();
        $aminaClinic = $this->createAminaClinic();

        // Act
        $response = $this->actingAsStaff($karim)->getJson('/api/v1/clinics');

        // Assert
        $response->assertOk()->assertJsonCount(3, 'data');

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertNotContains($aminaClinic->id, $ids);
    }

    /**
     * Opening another tenant's clinic gives 404, as if it didn't exist.
     */
    public function test_another_tenants_clinic_returns_404(): void
    {
        // Arrange
        $karim       = $this->karim();
        $aminaClinic = $this->createAminaClinic();

        // Act
        $response = $this->actingAsStaff($karim)->getJson("/api/v1/clinics/{$aminaClinic->id}");

        // Assert
        $response->assertStatus(404);
    }

    /**
     * Updating another tenant's clinic gives 404, and it stays unchanged.
     */
    public function test_updating_another_tenants_clinic_returns_404(): void
    {
        // Arrange
        $karim       = $this->karim();
        $aminaClinic = $this->createAminaClinic();

        // Act
        $response = $this->actingAsStaff($karim)
            ->putJson("/api/v1/clinics/{$aminaClinic->id}", ['phone_number' => '+213550009999']);

        // Assert
        $response->assertStatus(404);

        $this->assertDatabaseHas('clinics', [
            'id'           => $aminaClinic->id,
            'phone_number' => '+213660000001',
        ]);
    }

    /**
     * Someone who isn't logged in is stopped at the route.
     */
    public function test_guest_gets_401(): void
    {
        // Act
        $response = $this->getJson('/api/v1/clinics');

        // Assert
        $response->assertStatus(401);
    }

    /**
     * Karim, owner of Clinique Benali (from the seeders).
     */
    private function karim(): StaffUser
    {
        return StaffUser::where('email', 'karim@cliniquebenali.dz')->firstOrFail();
    }

    /**
     * Samira, receptionist at Clinique Benali (from the seeders).
     */
    private function samira(): StaffUser
    {
        return StaffUser::where('email', 'samira.hadj@cliniquebenali.dz')->firstOrFail();
    }

    /**
     * The Oran clinic of Clinique Benali (from the seeders).
     */
    private function oranClinic(): Clinic
    {
        return Clinic::where('name', 'Clinique Benali Oran')->firstOrFail();
    }

    /**
     * A second tenant with one clinic, since the seeders only create Benali.
     */
    private function createAminaClinic(): Clinic
    {
        $amina = Tenant::create([
            'name'              => 'Clinique Amina',
            'owner_name'        => 'Dr. Amina Haddad',
            'email'             => 'contact@cliniqueamina.dz',
            'phone'             => '+213660000000',
            'country'           => 'Algeria',
            'status'            => 'active',
            'subscription_plan' => 'professional',
        ]);

        return Clinic::create([
            'tenant_id'                   => $amina->id,
            'name'                        => 'Clinique Amina Algiers',
            'city'                        => 'Algiers',
            'address'                     => '12 Rue Krim Belkacem, Algiers',
            'phone_number'                => '+213660000001',
            'email'                       => 'algiers@cliniqueamina.dz',
            'operating_hours_start'       => '08:00:00',
            'operating_hours_end'         => '18:00:00',
            'min_receptionists_per_shift' => 2,
            'min_nurses_per_shift'        => 3,
            'min_doctors_per_shift'       => 2,
            'status'                      => 'active',
        ]);
    }
}