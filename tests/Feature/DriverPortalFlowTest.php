<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\AssignmentSegment;
use App\Models\Driver;
use App\Models\RentalCollection;
use App\Models\RentalPayment;
use App\Models\Tricycle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DriverPortalFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_get_started_opens_the_real_sign_in_form(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('user.sign-in'))
            ->assertSee('Get Started');

        $this->get(route('user.sign-in'))->assertOk()->assertSee('name="email"', false)->assertSee('name="password"', false);
    }

    public function test_driver_can_sign_in_and_is_sent_to_the_driver_dashboard(): void
    {
        [$user] = $this->makeDriver('Mina Driver', 'mina@example.test');
        $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'driver-password']);

        $response->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('user.dashboard'))->assertOk()->assertSee('Mina Driver');
    }

    public function test_invalid_credentials_and_missing_fields_are_reported(): void
    {
        $this->from(route('login'))->post(route('login.store'), ['email' => 'unknown@example.test', 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->from(route('login'))->post(route('login.store'), ['email' => '', 'password' => ''])
            ->assertRedirect(route('login'))->assertSessionHasErrors(['email', 'password']);
    }

    public function test_driver_can_only_view_their_own_assignment_and_payment_records(): void
    {
        [$driverUser, $driver] = $this->makeDriver('Mina Driver', 'mina@example.test');
        [, $otherDriver] = $this->makeDriver('Other Driver', 'other@example.test');
        $this->makeAssignment($driver, 'UNIT-MINA');
        [$otherUnit, $otherAssignment, $otherSegment] = $this->makeAssignment($otherDriver, 'UNIT-OTHER');
        $otherCollection = RentalCollection::create([
            'assignment_id' => $otherAssignment->id,
            'due_on' => now('Asia/Manila')->toDateString(),
            'expected_amount' => 200,
            'status' => 'open',
        ]);
        RentalPayment::create([
            'rental_collection_id' => $otherCollection->id,
            'assignment_segment_id' => $otherSegment->id,
            'driver_id' => $otherDriver->id,
            'unit_id' => $otherUnit->id,
            'amount_received' => 50,
            'received_at' => now(),
            'status' => 'recorded',
        ]);

        $this->actingAs($driverUser)->get(route('user.assignments'))
            ->assertOk()->assertSee('UNIT-MINA')->assertDontSee('UNIT-OTHER');
        $this->actingAs($driverUser)->get(route('user.payments'))
            ->assertOk()->assertDontSee('UNIT-OTHER')->assertDontSee('50.00');
        $this->actingAs($driverUser)->get(route('user.notifications'))
            ->assertOk()->assertDontSee('UNIT-OTHER');
    }

    public function test_dashboard_shows_assignment_and_real_rental_balance(): void
    {
        [$user, $driver] = $this->makeDriver('Mina Driver', 'mina@example.test');
        [$unit, $assignment, $segment] = $this->makeAssignment($driver, 'UNIT-MINA');
        $collection = RentalCollection::create([
            'assignment_id' => $assignment->id,
            'due_on' => now('Asia/Manila')->toDateString(),
            'expected_amount' => 200,
            'status' => 'open',
        ]);
        RentalPayment::create([
            'rental_collection_id' => $collection->id,
            'assignment_segment_id' => $segment->id,
            'driver_id' => $driver->id,
            'unit_id' => $unit->id,
            'amount_received' => 50,
            'received_at' => now(),
            'status' => 'recorded',
        ]);

        $this->actingAs($user)->get(route('user.dashboard'))
            ->assertOk()->assertSee('UNIT-MINA')->assertSee('₱ 200.00')->assertSee('₱ 50.00')->assertSee('₱ 150.00');
    }

    public function test_driver_can_update_their_own_profile(): void
    {
        [$user, $driver] = $this->makeDriver('Mina Driver', 'mina@example.test');

        $this->actingAs($user)->patch(route('user.profile.update'), [
            'fullName' => 'Mina Updated',
            'contact' => '+639171234567',
        ])->assertRedirect(route('user.profile'));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Mina Updated']);
        $this->assertDatabaseHas('drivers', ['id' => $driver->id, 'name' => 'Mina Updated', 'contact' => '+639171234567']);
    }

    public function test_role_protection_and_logout_prevent_access_to_protected_pages(): void
    {
        [$driverUser] = $this->makeDriver('Mina Driver', 'mina@example.test');
        $this->get(route('user.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($driverUser)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($driverUser)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('user.dashboard'))->assertRedirect(route('login'));

        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner)->get(route('user.dashboard'))->assertForbidden();
    }

    public function test_notification_read_endpoint_rejects_records_from_other_drivers(): void
    {
        [$driverUser] = $this->makeDriver('Mina Driver', 'mina@example.test');
        [, $otherDriver] = $this->makeDriver('Other Driver', 'other@example.test');
        [, $assignment, $segment] = $this->makeAssignment($otherDriver, 'UNIT-OTHER');
        $collection = RentalCollection::create([
            'assignment_id' => $assignment->id,
            'due_on' => now('Asia/Manila')->toDateString(),
            'expected_amount' => 200,
            'status' => 'open',
        ]);

        $this->actingAs($driverUser)->postJson(route('user.notifications.read'), ['key' => 'collection_'.$collection->id])->assertNotFound();
    }

    private function makeDriver(string $name, string $email): array
    {
        $driver = Driver::create(['name' => $name, 'driver_type' => 'regular', 'status' => 'active']);
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('driver-password'),
            'role' => 'driver',
            'driver_id' => $driver->id,
        ]);

        return [$user, $driver];
    }

    private function makeAssignment(Driver $driver, string $unitNumber): array
    {
        $startsAt = now('Asia/Manila')->startOfDay()->addHours(8);
        $endsAt = $startsAt->copy()->addHours(10);
        $unit = Tricycle::create([
            'unit_number' => $unitNumber,
            'plate_number' => $unitNumber.'-PLATE',
            'model' => 'Test Unit',
            'daily_rate' => 200,
            'status' => 'active',
        ]);
        $assignment = Assignment::create([
            'unit_id' => $unit->id,
            'original_driver_id' => $driver->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'scheduled',
        ]);
        $segment = AssignmentSegment::create([
            'assignment_id' => $assignment->id,
            'unit_id' => $unit->id,
            'driver_id' => $driver->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'is_initial' => true,
        ]);

        return [$unit, $assignment, $segment];
    }
}
