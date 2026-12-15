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

        $this->get(route('user.sign-in'))->assertOk()->assertSee('name="username"', false)->assertSee('name="password"', false);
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

    public function test_notification_receipt_survives_session_change(): void
    {
        [$user, $driver] = $this->makeDriver('Driver', 'driver@example.test');
        [, , $segment] = $this->makeAssignment($driver, 'T1');
        $this->actingAs($user)->get(route('user.notifications'))->assertOk()->assertSee('is-unread');
        $this->postJson(route('user.notifications.read'), ['key' => 'assignment_'.$segment->id])
            ->assertOk()->assertJsonPath('unread_count', 0);
        $this->flushSession();
        $this->actingAs($user)->get(route('user.notifications'))->assertOk()->assertDontSee('is-unread');
        $this->assertDatabaseHas('notification_reads', ['user_id' => $user->id, 'event_key' => 'assignment_'.$segment->id]);
    }

    public function test_admin_profile_edit_is_protected_and_rejects_stale_changes(): void
    {
        [$user, $driver] = $this->makeDriver('Driver', 'driver@example.test');
        $admin = User::factory()->create(['role' => 'admin']);
        $url = route('admin.drivers.update', $driver);
        $data = ['name' => 'Updated', 'contact' => '09123456789', 'driver_type' => 'regular',
            'version' => hash('sha256', serialize($driver->refresh()->only(['name', 'contact', 'driver_type'])))];
        $this->actingAs($user)->patch($url, $data)->assertForbidden();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee($url);
        $this->patch($url, $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Updated', $user->refresh()->name);
        $this->assertSame('09123456789', $driver->refresh()->contact);
        $this->patch($url, $data)->assertSessionHasErrors('version');
    }

    public function test_assignment_collection_maintenance_and_reports_flow(): void
    {
        [$user, $driver] = $this->makeDriver('Alex', 'alex@example.test');
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Tricycle::create(['unit_number' => 'A17', 'plate_number' => 'ABC123', 'model' => 'Test',
            'daily_rate' => 200, 'status' => 'active']);
        $date = now('Asia/Manila')->toDateString();
        $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'unit_id' => $unit->id, 'driver_id' => $driver->id,
            'starts_at' => $date.' 06:00', 'ends_at' => $date.' 17:00',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $collection = RentalCollection::sole();
        $this->assertSame($date, $collection->due_on->toDateString());
        $this->assertSame('06:00', Assignment::sole()->starts_at->timezone('Asia/Manila')->format('H:i'));
        $this->actingAs($user)->get(route('user.dashboard'))->assertOk()->assertSee('A17');
        $this->actingAs($user)->get(route('user.assignments'))->assertOk()->assertSee('A17');
        $payment = ['rental_collection_id' => $collection->id, 'amount_received' => '200.00',
            'received_at' => $date.' 13:00', 'receipt_reference' => 'TEST-17'];
        $this->actingAs($admin)->post(route('admin.payments.store'), $payment)->assertSessionHasNoErrors();
        $this->assertSame('settled', $collection->refresh()->status);
        $this->post(route('admin.payments.store'), $payment)->assertSessionHasErrors('amount_received');
        $this->assertDatabaseCount('rental_payments', 1);
        $this->post(route('admin.maintenance.store'), ['unit_id' => $unit->id, 'service_type' => 'inspection',
            'description' => 'Routine inspection', 'cost' => '40', 'service_date' => $date])->assertSessionHasNoErrors();
        $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('paymentTotal', fn ($v) => $v == 200)
            ->assertViewHas('maintenanceTotal', fn ($v) => $v == 40);
        $this->get(route('admin.dashboard', ['assignment_date' => now('Asia/Manila')->addDay()->toDateString()]))
            ->assertOk()->assertViewHas('assignments', fn ($rows) => $rows->isEmpty())
            ->assertViewHas('todayAssignments', fn ($rows) => $rows->count() === 1);
        $this->get(route('admin.dashboard', ['payment_query' => 'alex', 'payment_date' => $date]))
            ->assertOk()->assertViewHas('paymentHistory', fn ($rows) => $rows->count() === 1);
        $this->get(route('admin.dashboard', ['payment_query' => 'different']))
            ->assertOk()->assertViewHas('paymentHistory', fn ($rows) => $rows->isEmpty());
        $this->assertDatabaseHas('activity_logs', ['action' => 'rental_payment.recorded']);
        $this->actingAs($user)->get(route('user.payments'))->assertOk()->assertSee('200.00');
    }

    public function test_csv_import_is_atomic_and_export_is_available(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $csv = "name,contact,type\nAlex,09123456789,Regular\n";
        $upload = function ($content) {
            $path = storage_path('framework/testing-'.bin2hex(random_bytes(8)).'.csv');
            file_put_contents($path, $content);
            $this->beforeApplicationDestroyed(fn () => unlink($path));

            return ['record_type' => 'drivers',
                'csv_file' => new \Illuminate\Http\UploadedFile($path, 'drivers.csv', 'text/csv', null, true)];
        };
        $this->post(route('admin.imports.store'), $upload($csv."Invalid,123,Unknown\n"))->assertSessionHasErrors();
        $this->post(route('admin.imports.store'), $upload($csv."Alex,09111111111,Regular\n"))->assertSessionHasErrors('csv_file');
        $this->assertDatabaseCount('drivers', 0);
        $this->post(route('admin.imports.store'), $upload($csv))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('drivers', ['name' => 'Alex']);
        $this->get(route('admin.exports', 'collections'))->assertOk()->assertDownload();
    }

    public function test_replayed_partial_payment_and_invalid_precision_are_rejected(): void
    {
        [, $driver] = $this->makeDriver('Driver', 'driver@example.test');
        [, $assignment] = $this->makeAssignment($driver, 'T2');
        $collection = RentalCollection::create(['assignment_id' => $assignment->id, 'due_on' => today(),
            'expected_amount' => 200, 'status' => 'open']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $url = route('admin.payments.store');
        $data = ['submission_key' => (string) \Illuminate\Support\Str::uuid(), 'rental_collection_id' => $collection->id,
            'amount_received' => '25.50', 'received_at' => now()->toDateTimeString()];
        $this->post($url, array_replace($data, ['amount_received' => '0.001']))->assertSessionHasErrors('amount_received');
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->post($url, $data)->assertSessionHasErrors('amount_received');
        $this->assertDatabaseCount('rental_payments', 1);
        $payment = RentalPayment::sole();
        $this->post(route('admin.payments.correct', $payment), ['amount_received' => '30.00',
            'confirm' => '1', 'reason' => 'Correct receipt'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('voided', $payment->refresh()->status);
        $this->assertDatabaseHas('rental_payments', ['replaces_payment_id' => $payment->id, 'amount_received' => 30]);
    }

    public function test_archiving_rolls_back_when_audit_logging_fails(): void
    {
        [$account, $driver] = $this->makeDriver('Driver', 'driver@example.test');
        $this->mock(\App\Services\ActivityRecorder::class)
            ->shouldReceive('record')->once()->andThrow(new \RuntimeException('Audit unavailable'));
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('admin.drivers.archive', $driver), ['reason' => 'Test rollback'])->assertStatus(500);
        $this->assertNull($driver->refresh()->archived_at);
        $this->assertSame('driver', $account->refresh()->role);
    }

    public function test_inactive_driver_cannot_continue_using_a_session(): void
    {
        [$user, $driver] = $this->makeDriver('Test', 'test@example.test');
        $driver->update(['status' => 'inactive']);
        $this->actingAs($user);
        foreach (['dashboard', 'assignments', 'payments', 'notifications', 'profile'] as $page) {
            $this->get(route('user.'.$page))->assertForbidden();
        }
        $this->postJson(route('user.notifications.read'))->assertForbidden();
    }

    public function test_month_filter_and_midnight_use_the_manila_business_date(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-31 16:20:00', 'UTC'));
        [$user, $driver] = $this->makeDriver('Calendar', 'calendar@example.test');
        [, $assignment, $segment] = $this->makeAssignment($driver, 'T3');
        $this->actingAs($user)->get(route('user.assignments', ['period' => 'month']))
            ->assertOk()->assertSee('data-preview-date="2027-01-01"', false)->assertSee('T3');
        $collection = RentalCollection::create(['assignment_id' => $assignment->id, 'due_on' => '2027-01-01',
            'expected_amount' => 200, 'status' => 'open']);
        RentalPayment::create(['rental_collection_id' => $collection->id, 'driver_id' => $driver->id,
            'unit_id' => $segment->unit_id, 'amount_received' => 10, 'received_at' => now()]);
        $this->get(route('user.payments'))->assertOk()->assertSee('data-date="2027-01-01"', false);
    }

    public function test_security_headers_are_present_on_responses(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_notification_grouping_uses_manila_business_date_near_midnight(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2027-01-02 00:30:00', 'Asia/Manila')->utc());
        [$user, $driver] = $this->makeDriver('Midnight Notif', 'midnight-notif@trishift.test');
        $this->makeAssignment($driver, 'UNIT-MN1');
        $this->actingAs($user)
            ->get(route('user.notifications'))
            ->assertOk()
            ->assertSee('Today')
            ->assertDontSee('Yesterday');
    }

    public function test_owner_can_sign_in_with_username(): void
    {
        $owner = User::factory()->create([
            'name' => 'Felomina Sampani',
            'username' => 'felomina.sampani',
            'email' => 'felomina.sampani@trishift.local',
            'password' => Hash::make('felomina1457'),
            'role' => 'owner',
        ]);

        $this->post(route('login.store'), [
            'username' => 'felomina.sampani',
            'password' => 'felomina1457',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($owner);
    }

    public function test_admin_can_complete_an_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'owner']);
        [, $driver] = $this->makeDriver('Complete Driver', 'complete-driver@trishift.test');
        [, $assignment] = $this->makeAssignment($driver, 'UNIT-CMP1');

        $this->actingAs($admin)
            ->patch(route('admin.assignments.complete', $assignment))
            ->assertRedirect();

        $this->assertSame('completed', $assignment->fresh()->status);
    }

    public function test_admin_can_mark_maintenance_as_completed(): void
    {
        $admin = User::factory()->create(['role' => 'owner']);
        [, $driver] = $this->makeDriver('Maint Driver', 'maint-driver@trishift.test');
        [$unit] = $this->makeAssignment($driver, 'UNIT-MNT1');

        $this->actingAs($admin)->post(route('admin.maintenance.store'), [
            'unit_id' => $unit->id,
            'service_type' => 'other',
            'other_reason' => 'Brake pad replacement',
            'maintenance_action' => 'start_now',
            'service_date' => '2026-12-16',
            'cost' => 150,
        ])->assertRedirect();

        $record = \App\Models\MaintenanceRecord::sole();
        $this->assertSame('in_progress', $record->status);
        $this->assertSame('maintenance', $unit->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.maintenance.complete', $record))
            ->assertRedirect();

        $this->assertSame('completed', $record->fresh()->status);
        $this->assertSame('active', $unit->fresh()->status);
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
