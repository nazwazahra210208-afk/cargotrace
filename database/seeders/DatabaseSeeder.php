<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@cargotrace.com'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        $operator = User::updateOrCreate(
            ['email' => 'operator@cargotrace.com'],
            [
                'name' => 'Logistics Operator',
                'password' => Hash::make('password123'),
                'role' => 'operator',
            ]
        );

        $customersData = [
            ['name' => 'Luxury Customer', 'email' => 'customer@cargotrace.com'],
            ['name' => 'PT Maju Sejahtera Abadi', 'email' => 'maju@cargotrace.com'],
            ['name' => 'Global Maritime Express', 'email' => 'global@cargotrace.com'],
            ['name' => 'Nusantara Trading Co.', 'email' => 'nusantara@cargotrace.com'],
        ];

        $createdCustomers = [];
        foreach ($customersData as $cust) {
            $createdCustomers[] = User::updateOrCreate(
                ['email' => $cust['email']],
                [
                    'name' => $cust['name'],
                    'password' => Hash::make('password123'),
                    'role' => 'customer',
                ]
            );
        }

        $locations = [
            ['name' => 'Pelabuhan Tanjung Priok', 'city' => 'Jakarta', 'country' => 'Indonesia', 'latitude' => -6.1054, 'longitude' => 106.8856],
            ['name' => 'Pelabuhan Tanjung Perak', 'city' => 'Surabaya', 'country' => 'Indonesia', 'latitude' => -7.2000, 'longitude' => 112.7333],
            ['name' => 'Port of Singapore', 'city' => 'Singapore', 'country' => 'Singapore', 'latitude' => 1.290270, 'longitude' => 103.851959],
            ['name' => 'Port of Shanghai', 'city' => 'Shanghai', 'country' => 'China', 'latitude' => 31.2304, 'longitude' => 121.4737],
            ['name' => 'Port of Rotterdam', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'latitude' => 51.9244, 'longitude' => 4.4777],
            ['name' => 'Port of Los Angeles', 'city' => 'Los Angeles', 'country' => 'United States', 'latitude' => 33.7430, 'longitude' => -118.2673],
            ['name' => 'Port of Dubai (Jebel Ali)', 'city' => 'Dubai', 'country' => 'United Arab Emirates', 'latitude' => 25.0112, 'longitude' => 55.0601],
            ['name' => 'Port of Busan', 'city' => 'Busan', 'country' => 'South Korea', 'latitude' => 35.1796, 'longitude' => 129.0756],
            ['name' => 'Port of Hamburg', 'city' => 'Hamburg', 'country' => 'Germany', 'latitude' => 53.5511, 'longitude' => 9.9937],
            ['name' => 'Port of Tokyo', 'city' => 'Tokyo', 'country' => 'Japan', 'latitude' => 35.6762, 'longitude' => 139.6503],
        ];

        $createdLocations = [];
        foreach ($locations as $loc) {
            $createdLocations[] = Location::updateOrCreate(['name' => $loc['name']], $loc);
        }

        $carriers = [
            ['name' => 'Maersk Line', 'code' => 'MSK', 'contact_number' => '+45 3363 3363'],
            ['name' => 'Mediterranean Shipping Company (MSC)', 'code' => 'MSC', 'contact_number' => '+41 22 703 8888'],
            ['name' => 'CMA CGM', 'code' => 'CMG', 'contact_number' => '+33 4 88 91 90 00'],
            ['name' => 'COSCO Shipping', 'code' => 'COS', 'contact_number' => '+86 21 6596 6666'],
            ['name' => 'Hapag-Lloyd', 'code' => 'HPL', 'contact_number' => '+49 40 3001 0'],
            ['name' => 'Evergreen Marine', 'code' => 'EMC', 'contact_number' => '+886 2 2505 7777'],
            ['name' => 'PT Pelni (Persero)', 'code' => 'PLN', 'contact_number' => '+62 21 162'],
            ['name' => 'PT Samudera Indonesia', 'code' => 'SMD', 'contact_number' => '+62 21 541 3000'],
        ];

        $createdCarriers = [];
        foreach ($carriers as $car) {
            $createdCarriers[] = Carrier::updateOrCreate(['code' => $car['code']], $car);
        }

        $etaService = app(EtaService::class);

        $shipmentsData = [
            [
                'shipment_number' => 'CRG-2026-001',
                'user_id' => $createdCustomers[0]->id,
                'carrier_id' => $createdCarriers[0]->id,
                'origin_location_id' => $createdLocations[0]->id,
                'destination_location_id' => $createdLocations[4]->id,
                'cargo_type' => 'Suku Cadang Mesin Industri',
                'weight' => 1250.00,
                'volume' => 15.50,
                'expected_departure_date' => now()->subDays(5)->toDateString(),
                'expected_arrival_date' => now()->addDays(6)->toDateString(),
                'status' => 'IN_TRANSIT',
            ],
            [
                'shipment_number' => 'CRG-2026-002',
                'user_id' => $createdCustomers[1]->id,
                'carrier_id' => $createdCarriers[1]->id,
                'origin_location_id' => $createdLocations[3]->id,
                'destination_location_id' => $createdLocations[1]->id,
                'cargo_type' => 'Komponen Elektronik & Gadget',
                'weight' => 850.50,
                'volume' => 8.20,
                'expected_departure_date' => now()->subDays(8)->toDateString(),
                'expected_arrival_date' => now()->subDays(1)->toDateString(),
                'actual_arrival_at' => now()->subDays(1),
                'status' => 'DELIVERED',
            ],
            [
                'shipment_number' => 'CRG-2026-003',
                'user_id' => $createdCustomers[0]->id,
                'carrier_id' => $createdCarriers[2]->id,
                'origin_location_id' => $createdLocations[0]->id,
                'destination_location_id' => $createdLocations[8]->id,
                'cargo_type' => 'Produk Tekstil & Garmen Ekspor',
                'weight' => 2100.00,
                'volume' => 24.00,
                'expected_departure_date' => now()->subDays(10)->toDateString(),
                'expected_arrival_date' => now()->subDays(2)->toDateString(),
                'status' => 'IN_TRANSIT', // Intentionally delayed (>24h HIGH)
            ],
            [
                'shipment_number' => 'CRG-2026-004',
                'user_id' => $createdCustomers[3]->id,
                'carrier_id' => $createdCarriers[3]->id,
                'origin_location_id' => $createdLocations[7]->id,
                'destination_location_id' => $createdLocations[1]->id,
                'cargo_type' => 'Bahan Baku Kemasan & Plastik',
                'weight' => 1640.75,
                'volume' => 18.40,
                'expected_departure_date' => now()->addDays(1)->toDateString(),
                'expected_arrival_date' => now()->addDays(15)->toDateString(),
                'status' => 'BOOKED',
            ],
            [
                'shipment_number' => 'CRG-2026-005',
                'user_id' => $createdCustomers[2]->id,
                'carrier_id' => $createdCarriers[7]->id,
                'origin_location_id' => $createdLocations[2]->id,
                'destination_location_id' => $createdLocations[9]->id,
                'cargo_type' => 'Peralatan Medis & Laboratorium',
                'weight' => 620.00,
                'volume' => 6.75,
                'expected_departure_date' => now()->subDays(1)->toDateString(),
                'expected_arrival_date' => now()->addDays(9)->toDateString(),
                'status' => 'PICKED_UP',
            ],
        ];

        $seededShipments = [];
        foreach ($shipmentsData as $shp) {
            $shipment = Shipment::updateOrCreate(
                ['shipment_number' => $shp['shipment_number']],
                $shp
            );
            $etaService->sync($shipment);
            $seededShipments[$shp['shipment_number']] = $shipment;

            if ($shipment->items()->count() === 0) {
                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'item_name' => $shipment->cargo_type,
                    'sku' => 'SKU-'.$shipment->id.'01',
                    'quantity' => 10,
                    'weight' => $shipment->weight,
                    'volume' => $shipment->volume,
                    'description' => 'Standard containerized cargo item',
                ]);
            }
        }

        // Seed rich chronological tracking points with coordinates for CRG-2026-001
        $s1 = $seededShipments['CRG-2026-001'];
        if ($s1->trackingEvents()->count() === 0) {
            TrackingEvent::create([
                'shipment_id' => $s1->id,
                'status' => 'CREATED',
                'location_description' => 'Pelabuhan Tanjung Priok, Jakarta',
                'latitude' => -6.1054,
                'longitude' => 106.8856,
                'description' => 'Order registered and container assigned.',
                'occurred_at' => now()->subDays(5),
                'is_exception' => false,
                'created_by' => $operator->id,
            ]);
            TrackingEvent::create([
                'shipment_id' => $s1->id,
                'status' => 'IN_TRANSIT',
                'location_description' => 'Port of Singapore (Transshipment Hub)',
                'latitude' => 1.290270,
                'longitude' => 103.851959,
                'description' => 'Vessel berthed and departed Singapore hub toward Suez corridor.',
                'occurred_at' => now()->subDays(3),
                'is_exception' => false,
                'created_by' => $operator->id,
            ]);
            TrackingEvent::create([
                'shipment_id' => $s1->id,
                'status' => 'IN_TRANSIT',
                'location_description' => 'Port of Dubai (Jebel Ali)',
                'latitude' => 25.0112,
                'longitude' => 55.0601,
                'description' => 'Cargo cleared intermediate checkpoint in Jebel Ali.',
                'occurred_at' => now()->subDay(),
                'is_exception' => false,
                'created_by' => $operator->id,
            ]);
        }

        // Seed delayed shipment CRG-2026-003 with tracking + OPEN exception
        $s3 = $seededShipments['CRG-2026-003'];
        if ($s3->trackingEvents()->count() === 0) {
            TrackingEvent::create([
                'shipment_id' => $s3->id,
                'status' => 'CREATED',
                'location_description' => 'Pelabuhan Tanjung Priok, Jakarta',
                'latitude' => -6.1054,
                'longitude' => 106.8856,
                'description' => 'Export manifest verified.',
                'occurred_at' => now()->subDays(10),
                'is_exception' => false,
                'created_by' => $operator->id,
            ]);
            TrackingEvent::create([
                'shipment_id' => $s3->id,
                'status' => 'EXCEPTION: CUSTOMS_HOLD',
                'location_description' => 'Port of Singapore',
                'latitude' => 1.290270,
                'longitude' => 103.851959,
                'description' => '[HIGH] Additional customs inspection required for textile HS code.',
                'occurred_at' => now()->subDays(3),
                'is_exception' => true,
                'created_by' => $operator->id,
            ]);
        }

        if ($s3->exceptions()->count() === 0) {
            ShipmentException::create([
                'shipment_id' => $s3->id,
                'exception_type' => 'CUSTOMS_HOLD',
                'severity' => 'HIGH',
                'status' => 'OPEN',
                'description' => 'Additional customs inspection required for textile HS code at Singapore transshipment.',
                'reported_by' => $operator->id,
                'detected_at' => now()->subDays(3),
            ]);
        }

        $s5 = $seededShipments['CRG-2026-005'];
        if ($s5->exceptions()->count() === 0) {
            ShipmentException::create([
                'shipment_id' => $s5->id,
                'exception_type' => 'PORT_CONGESTION',
                'severity' => 'MEDIUM',
                'status' => 'INVESTIGATING',
                'description' => 'Berth queue delay at origin terminal.',
                'reported_by' => $operator->id,
                'detected_at' => now()->subHours(18),
            ]);
        }

        if (AppNotification::count() === 0) {
            AppNotification::create([
                'user_id' => $createdCustomers[0]->id,
                'shipment_id' => $s3->id,
                'title' => 'Peringatan Kendala CRG-2026-003: CUSTOMS_HOLD',
                'message' => 'Terdeteksi kendala (HIGH): Additional customs inspection required at Singapore transshipment.',
                'type' => 'EXCEPTION_ALERT',
            ]);
            AppNotification::create([
                'user_id' => $createdCustomers[0]->id,
                'shipment_id' => $s1->id,
                'title' => 'Update Tracking CRG-2026-001',
                'message' => 'IN_TRANSIT di Port of Dubai (Jebel Ali): Cargo cleared intermediate checkpoint.',
                'type' => 'TRACKING_UPDATE',
            ]);
        }

        if (AuditLog::count() === 0) {
            AuditLog::create([
                'user_id' => $admin->id,
                'action' => 'SEED',
                'target_entity' => 'System',
                'details' => 'Initial master logistics data and sample shipments seeded.',
            ]);
        }
    }
}
