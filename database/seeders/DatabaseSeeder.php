<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Location;
use App\Models\Carrier;
use App\Models\Shipment;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Akun Administrator
        User::updateOrCreate(
            ['email' => 'admin@cargotrace.com'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('password123'),
                'role' => 'admin'
            ]
        );

        // 2. Akun Logistics Operator
        User::updateOrCreate(
            ['email' => 'operator@cargotrace.com'],
            [
                'name' => 'Logistics Operator',
                'password' => Hash::make('password123'),
                'role' => 'operator'
            ]
        );

        // 3. Daftar Banyak Akun Customer Sekaligus Langsung dari Database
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
                    'role' => 'customer'
                ]
            );
        }

        // 4. Master Data Pelabuhan / Lokasi Hub di Seluruh Dunia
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

        // 5. Master Data Carrier / Perusahaan Pelayaran Global (pakai contact_number sesuai migration)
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

        // 6. Data Contoh Pengiriman (Shipments)
        if (count($createdLocations) >= 10 && count($createdCarriers) >= 8 && count($createdCustomers) >= 4) {
            $shipments = [
                [
                    'shipment_number' => 'CRG-2026-001',
                    'user_id' => $createdCustomers[0]->id,
                    'carrier_id' => $createdCarriers[0]->id,
                    'origin_location_id' => $createdLocations[0]->id,
                    'destination_location_id' => $createdLocations[2]->id,
                    'cargo_type' => 'Suku Cadang Mesin Industri',
                    'weight' => 1250.00,
                    'volume' => 15.50,
                    'expected_departure_date' => now()->subDays(2),
                    'expected_arrival_date' => now()->addDays(3),
                    'status' => 'In Transit',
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
                    'expected_departure_date' => now()->subDays(5),
                    'expected_arrival_date' => now()->subDays(1),
                    'status' => 'Delivered',
                ],
                [
                    'shipment_number' => 'CRG-2026-003',
                    'user_id' => $createdCustomers[2]->id,
                    'carrier_id' => $createdCarriers[2]->id,
                    'origin_location_id' => $createdLocations[0]->id,
                    'destination_location_id' => $createdLocations[4]->id,
                    'cargo_type' => 'Produk Tekstil & Garmen Ekspor',
                    'weight' => 2100.00,
                    'volume' => 24.00,
                    'expected_departure_date' => now()->subDays(1),
                    'expected_arrival_date' => now()->addDays(11),
                    'status' => 'In Transit',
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
                    'expected_departure_date' => now()->addDays(1),
                    'expected_arrival_date' => now()->addDays(15),
                    'status' => 'BOOKED',
                ],
                [
                    'shipment_number' => 'CRG-2026-005',
                    'user_id' => $createdCustomers[0]->id,
                    'carrier_id' => $createdCarriers[7]->id,
                    'origin_location_id' => $createdLocations[2]->id,
                    'destination_location_id' => $createdLocations[9]->id,
                    'cargo_type' => 'Peralatan Medis & Laboratorium',
                    'weight' => 620.00,
                    'volume' => 6.75,
                    'expected_departure_date' => now()->subDays(3),
                    'expected_arrival_date' => now()->addDays(9),
                    'status' => 'In Transit',
                ],
            ];

            foreach ($shipments as $shp) {
                Shipment::updateOrCreate(
                    ['shipment_number' => $shp['shipment_number']],
                    $shp
                );
            }
        }
    }
}