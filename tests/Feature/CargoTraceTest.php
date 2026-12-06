<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CargoTraceTest extends TestCase
{
    use RefreshDatabase;

    private function seedLogisticsActors(): array
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $operator = User::create([
            'name' => 'Operator Test',
            'email' => 'operator@test.com',
            'password' => Hash::make('password123'),
            'role' => 'operator',
        ]);

        $customer = User::create([
            'name' => 'Customer Test',
            'email' => 'customer@test.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $otherCustomer = User::create([
            'name' => 'Other Customer',
            'email' => 'other@test.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $carrier = Carrier::create([
            'name' => 'Maersk Line',
            'code' => 'MSK',
            'contact_number' => '+45 3363 3363',
        ]);

        $origin = Location::create([
            'name' => 'Pelabuhan Tanjung Priok',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'latitude' => -6.1054,
            'longitude' => 106.8856,
        ]);

        $destination = Location::create([
            'name' => 'Port of Rotterdam',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'latitude' => 51.9244,
            'longitude' => 4.4777,
        ]);

        return compact('admin', 'operator', 'customer', 'otherCustomer', 'carrier', 'origin', 'destination');
    }

    public function test_user_can_login_with_valid_credentials_and_fails_with_invalid(): void
    {
        $user = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors();

        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'password123',
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_unauthenticated_and_role_authorization_boundaries(): void
    {
        $actors = $this->seedLogisticsActors();

        $this->get('/dashboard')->assertRedirect('/');
        $this->get('/shipments')->assertRedirect('/');
        $this->get('/admin/dashboard')->assertRedirect('/');

        $this->actingAs($actors['customer'])
            ->get('/admin/dashboard')
            ->assertStatus(403);

        $this->actingAs($actors['customer'])
            ->get('/shipments')
            ->assertStatus(403);

        $this->actingAs($actors['operator'])
            ->get('/admin/dashboard')
            ->assertStatus(403);

        $shipment = Shipment::create([
            'shipment_number' => 'CRG-AUTH-001',
            'user_id' => $actors['customer']->id,
            'carrier_id' => $actors['carrier']->id,
            'origin_location_id' => $actors['origin']->id,
            'destination_location_id' => $actors['destination']->id,
            'cargo_type' => 'Machinery',
            'weight' => 1000,
            'volume' => 10,
            'expected_departure_date' => now()->toDateString(),
            'expected_arrival_date' => now()->addDays(5)->toDateString(),
            'status' => 'CREATED',
        ]);

        $this->actingAs($actors['otherCustomer'])
            ->get('/track/'.$shipment->shipment_number)
            ->assertStatus(403);

        $this->actingAs($actors['otherCustomer'])
            ->get('/shipments/detail/'.$shipment->id)
            ->assertStatus(403);

        $this->actingAs($actors['customer'])
            ->get('/track/'.$shipment->shipment_number)
            ->assertStatus(200);
    }

    public function test_shipment_lifecycle_transitions_and_terminal_lock(): void
    {
        $actors = $this->seedLogisticsActors();

        $this->actingAs($actors['operator'])->post('/shipments', [
            'shipment_number' => 'CRG-LIFE-001',
            'user_id' => $actors['customer']->id,
            'carrier_id' => $actors['carrier']->id,
            'origin_location_id' => $actors['origin']->id,
            'destination_location_id' => $actors['destination']->id,
            'cargo_type' => 'Electronics Container',
            'weight' => 1500,
            'volume' => 24.5,
            'expected_departure_date' => now()->format('Y-m-d'),
            'expected_arrival_date' => now()->addDays(5)->format('Y-m-d'),
        ])->assertRedirect('/shipments');

        $shipment = Shipment::where('shipment_number', 'CRG-LIFE-001')->firstOrFail();
        $this->assertEquals('CREATED', $shipment->status);
        $this->assertEquals(1, ShipmentItem::where('shipment_id', $shipment->id)->count());

        // Invalid skip transition CREATED -> DELIVERED must fail
        $this->actingAs($actors['operator'])
            ->post('/shipments/'.$shipment->id.'/status', ['status' => 'DELIVERED'])
            ->assertSessionHasErrors('status');
        $this->assertEquals('CREATED', $shipment->fresh()->status);

        // Valid step-by-step lifecycle: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        foreach (['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $nextStatus) {
            $this->actingAs($actors['operator'])
                ->post('/shipments/'.$shipment->id.'/status', ['status' => $nextStatus])
                ->assertSessionHasNoErrors();
            $this->assertEquals($nextStatus, $shipment->fresh()->status);
        }

        // Terminal DELIVERED cannot revert
        $this->actingAs($actors['operator'])
            ->post('/shipments/'.$shipment->id.'/status', ['status' => 'IN_TRANSIT'])
            ->assertSessionHasErrors('status');
        $this->assertEquals('DELIVERED', $shipment->fresh()->status);
    }

    public function test_tracking_event_chronological_validation_and_map_coordinates(): void
    {
        $actors = $this->seedLogisticsActors();

        $shipment = Shipment::create([
            'shipment_number' => 'CRG-TRK-001',
            'user_id' => $actors['customer']->id,
            'carrier_id' => $actors['carrier']->id,
            'origin_location_id' => $actors['origin']->id,
            'destination_location_id' => $actors['destination']->id,
            'cargo_type' => 'Medical Supplies',
            'weight' => 500,
            'volume' => 5,
            'expected_departure_date' => now()->subDays(2)->toDateString(),
            'expected_arrival_date' => now()->addDays(4)->toDateString(),
            'status' => 'IN_TRANSIT',
        ]);

        $t1 = now()->subHours(10)->format('Y-m-d H:i:s');
        $tEarlier = now()->subHours(20)->format('Y-m-d H:i:s');

        $this->actingAs($actors['operator'])
            ->post('/shipments/'.$shipment->id.'/tracking-events', [
                'title' => 'Vessel Berthed at Singapore',
                'location_name' => 'Port of Singapore',
                'latitude' => 1.29027,
                'longitude' => 103.851959,
                'occurred_at' => $t1,
                'description' => 'Cleared transshipment berth.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertEquals(1, TrackingEvent::where('shipment_id', $shipment->id)->count());

        // Earlier timestamp must be rejected to guarantee chronological order
        $this->actingAs($actors['operator'])
            ->post('/shipments/'.$shipment->id.'/tracking-events', [
                'title' => 'Out-of-order Event',
                'location_name' => 'Jakarta',
                'occurred_at' => $tEarlier,
                'description' => 'Should fail.',
            ])
            ->assertSessionHasErrors('occurred_at');

        $this->assertEquals(1, TrackingEvent::where('shipment_id', $shipment->id)->count());
    }

    public function test_eta_delay_deterministic_severity_rules(): void
    {
        $actors = $this->seedLogisticsActors();
        $etaService = app(EtaService::class);

        $onTime = Shipment::create([
            'shipment_number' => 'CRG-ETA-001',
            'user_id' => $actors['customer']->id,
            'carrier_id' => $actors['carrier']->id,
            'origin_location_id' => $actors['origin']->id,
            'destination_location_id' => $actors['destination']->id,
            'cargo_type' => 'Goods',
            'weight' => 100,
            'volume' => 2,
            'expected_departure_date' => now()->subDays(2)->toDateString(),
            'expected_arrival_date' => now()->addDays(2)->toDateString(),
            'status' => 'IN_TRANSIT',
        ]);
        $evalOnTime = $etaService->evaluate($onTime);
        $this->assertFalse($evalOnTime['is_delayed']);
        $this->assertEquals('ON_TIME', $evalOnTime['severity']);

        $lowDelay = Shipment::create([
            'shipment_number' => 'CRG-ETA-002',
            'user_id' => $actors['customer']->id,
            'carrier_id' => $actors['carrier']->id,
            'origin_location_id' => $actors['origin']->id,
            'destination_location_id' => $actors['destination']->id,
            'cargo_type' => 'Goods',
            'weight' => 100,
            'volume' => 2,
            'expected_departure_date' => now()->subDays(5)->toDateString(),
            'expected_arrival_date' => now()->subDays(1)->toDateString(),
            'actual_arrival_at' => now()->subDays(1)->endOfDay()->addHours(4),
            'status' => 'DELIVERED',
        ]);
        $evalLow = $etaService->evaluate($lowDelay);
        $this->assertTrue($evalLow['is_delayed']);
        $this->assertEquals(4, $evalLow['delay_hours']);
        $this->assertEquals('LOW', $evalLow['severity']);

        $mediumDelay = Shipment::create([
            'shipment_number' => 'CRG-ETA-003',
            'user_id' => $actors['customer']->id,
            'carrier_id' => $actors['carrier']->id,
            'origin_location_id' => $actors['origin']->id,
            'destination_location_id' => $actors['destination']->id,
            'cargo_type' => 'Goods',
            'weight' => 100,
            'volume' => 2,
            'expected_departure_date' => now()->subDays(5)->toDateString(),
            'expected_arrival_date' => now()->subDays(1)->toDateString(),
            'actual_arrival_at' => now()->subDays(1)->endOfDay()->addHours(14),
            'status' => 'DELIVERED',
        ]);
        $evalMed = $etaService->evaluate($mediumDelay);
        $this->assertEquals('MEDIUM', $evalMed['severity']);

        $highDelay = Shipment::create([
            'shipment_number' => 'CRG-ETA-004',
            'user_id' => $actors['customer']->id,
            'carrier_id' => $actors['carrier']->id,
            'origin_location_id' => $actors['origin']->id,
            'destination_location_id' => $actors['destination']->id,
            'cargo_type' => 'Goods',
            'weight' => 100,
            'volume' => 2,
            'expected_departure_date' => now()->subDays(5)->toDateString(),
            'expected_arrival_date' => now()->subDays(2)->toDateString(),
            'status' => 'IN_TRANSIT',
        ]);
        $evalHigh = $etaService->evaluate($highDelay);
        $this->assertTrue($evalHigh['is_delayed']);
        $this->assertEquals('HIGH', $evalHigh['severity']);
    }

    public function test_exception_creation_workflow_notifications_and_timeline_distinction(): void
    {
        $actors = $this->seedLogisticsActors();

        $shipment = Shipment::create([
            'shipment_number' => 'CRG-EXC-001',
            'user_id' => $actors['customer']->id,
            'carrier_id' => $actors['carrier']->id,
            'origin_location_id' => $actors['origin']->id,
            'destination_location_id' => $actors['destination']->id,
            'cargo_type' => 'Textiles',
            'weight' => 900,
            'volume' => 12,
            'expected_departure_date' => now()->subDays(2)->toDateString(),
            'expected_arrival_date' => now()->addDays(4)->toDateString(),
            'status' => 'IN_TRANSIT',
        ]);

        $this->actingAs($actors['operator'])
            ->post('/shipments/'.$shipment->id.'/exceptions', [
                'exception_type' => 'CUSTOMS_HOLD',
                'severity' => 'HIGH',
                'description' => 'Pending customs clearance inspection.',
            ])
            ->assertSessionHasNoErrors();

        $exception = ShipmentException::where('shipment_id', $shipment->id)->firstOrFail();
        $this->assertEquals('OPEN', $exception->status);
        $this->assertNotNull($exception->detected_at);
        $this->assertTrue((bool) TrackingEvent::where('shipment_id', $shipment->id)->where('is_exception', true)->exists());
        $this->assertGreaterThan(0, AppNotification::where('user_id', $actors['customer']->id)->count());

        $this->actingAs($actors['operator'])
            ->patch('/exceptions/'.$exception->id.'/status', [
                'status' => 'RESOLVED',
                'resolution_notes' => 'Customs documents cleared.',
            ])
            ->assertSessionHasNoErrors();

        $exception->refresh();
        $this->assertEquals('RESOLVED', $exception->status);
        $this->assertNotNull($exception->resolved_at);
    }

    public function test_rest_api_auth_filters_pagination_exceptions_and_notifications(): void
    {
        $actors = $this->seedLogisticsActors();

        $shipmentA = Shipment::create([
            'shipment_number' => 'CRG-API-001',
            'user_id' => $actors['customer']->id,
            'carrier_id' => $actors['carrier']->id,
            'origin_location_id' => $actors['origin']->id,
            'destination_location_id' => $actors['destination']->id,
            'cargo_type' => 'Machinery',
            'weight' => 2000,
            'volume' => 30,
            'expected_departure_date' => now()->format('Y-m-d'),
            'expected_arrival_date' => now()->addDays(7)->format('Y-m-d'),
            'status' => 'IN_TRANSIT',
        ]);

        $this->getJson('/api/shipments')->assertStatus(401);

        $loginCustomerB = $this->postJson('/api/login', [
            'email' => 'other@test.com',
            'password' => 'password123',
        ])->assertStatus(200);

        $tokenB = $loginCustomerB->json('token');

        $this->withHeader('Authorization', 'Bearer '.$tokenB)
            ->getJson('/api/shipments/'.$shipmentA->id)
            ->assertStatus(403);

        $loginOperator = $this->postJson('/api/login', [
            'email' => 'operator@test.com',
            'password' => 'password123',
        ])->assertStatus(200);
        $opToken = $loginOperator->json('token');

        // Search filter (verifies LIKE query without backslash bug)
        $this->withHeader('Authorization', 'Bearer '.$opToken)
            ->getJson('/api/shipments?shipment_number=API-001')
            ->assertStatus(200)
            ->assertJsonPath('total', 1);

        // API exception create + resolve
        $excRes = $this->withHeader('Authorization', 'Bearer '.$opToken)
            ->postJson('/api/shipments/'.$shipmentA->id.'/exceptions', [
                'exception_type' => 'WEATHER_DELAY',
                'severity' => 'MEDIUM',
                'description' => 'Rough sea conditions along corridor.',
            ])
            ->assertStatus(201);

        $excId = $excRes->json('data.id');

        $this->withHeader('Authorization', 'Bearer '.$opToken)
            ->patchJson('/api/exceptions/'.$excId, [
                'status' => 'RESOLVED',
                'resolution_notes' => 'Storm cleared.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'RESOLVED');

        // Customer A notifications via API
        $loginCustomerA = $this->postJson('/api/login', [
            'email' => 'customer@test.com',
            'password' => 'password123',
        ])->assertStatus(200);
        $tokenA = $loginCustomerA->json('token');

        $notifRes = $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/notifications')
            ->assertStatus(200);

        $notifId = $notifRes->json('data.0.id');
        $this->assertNotNull($notifId);

        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->patchJson('/api/notifications/'.$notifId.'/read')
            ->assertStatus(200);
    }

    public function test_external_weather_and_geocoding_services_handle_failures_gracefully(): void
    {
        Http::fake([
            '*' => Http::response(null, 500),
        ]);

        $weatherService = app(WeatherService::class);
        $weather = $weatherService->getWeather(-6.1054, 106.8856);
        $this->assertFalse($weather['available']);
        $this->assertEquals('Service Unavailable', $weather['condition']);

        $geocodingService = app(GeocodingService::class);
        $geo = $geocodingService->geocode('Jakarta, Indonesia');
        $this->assertNull($geo);
    }

    public function test_seeder_and_role_dashboards_render_without_errors(): void
    {
        Http::fake([
            '*' => Http::response(['current_weather' => ['temperature' => 29.5, 'weathercode' => 0, 'windspeed' => 12.3]], 200),
        ]);

        $this->seed();

        $admin = User::where('email', 'admin@cargotrace.com')->firstOrFail();
        $operator = User::where('email', 'operator@cargotrace.com')->firstOrFail();
        $customer = User::where('email', 'customer@cargotrace.com')->firstOrFail();
        $shipment = Shipment::where('shipment_number', 'CRG-2026-001')->firstOrFail();

        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/shipments')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/shipments/create')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/shipments/'.$shipment->id.'/edit')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/carriers')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/carriers/create')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/locations')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/locations/create')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/users')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/users/create')->assertStatus(200);
        $this->actingAs($operator)->get('/dashboard')->assertStatus(200);
        $this->actingAs($operator)->get('/shipments')->assertStatus(200);
        $this->actingAs($operator)->get('/shipments/create')->assertStatus(200);
        $this->actingAs($operator)->get('/track/'.$shipment->shipment_number)->assertStatus(200);
        $this->actingAs($customer)->get('/dashboard')->assertStatus(200);
        $this->actingAs($customer)->get('/track/'.$shipment->shipment_number)->assertStatus(200);
        $this->get('/track')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
    }
}
