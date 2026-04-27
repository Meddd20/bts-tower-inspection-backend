<?php

namespace Database\Seeders;

use App\Models\Inspection;
use App\Models\InspectionItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class InspectionSeeder extends Seeder
{
    public function run(): void
    {
        $tech1 = User::where('email', 'tech1@example.com')->first();
        $tech2 = User::where('email', 'tech2@example.com')->first();
        $admin = User::where('email', 'admin@example.com')->first();

        $inspections = [
            [
                'id'            => Str::uuid(),
                'title'         => 'Tower BTS Seminyak #3',
                'location_name' => 'Jl. Sunset Road, Seminyak',
                'latitude'      => -8.6910,
                'longitude'     => 115.1627,
                'status'        => 'assigned',
                'assigned_to'   => $tech1->id,
                'assigned_by'   => $admin->id,
                'deadline'      => now()->addDays(3),
                'items'         => [
                    'Cek kondisi pondasi tower',
                    'Periksa kabel grounding',
                    'Cek panel listrik utama',
                    'Periksa kondisi antena',
                    'Cek baterai backup',
                ],
            ],
            [
                'id'            => Str::uuid(),
                'title'         => 'Tower BTS Kuta #7',
                'location_name' => 'Jl. Legian, Kuta',
                'latitude'      => -8.7195,
                'longitude'     => 115.1686,
                'status'        => 'in_progress',
                'assigned_to'   => $tech1->id,
                'assigned_by'   => $admin->id,
                'deadline'      => now()->addDays(1),
                'items'         => [
                    'Cek kondisi fisik tower',
                    'Periksa sistem penangkal petir',
                    'Cek koneksi fiber optik',
                    'Periksa AC shelter',
                ],
            ],
            [
                'id'            => Str::uuid(),
                'title'         => 'Tower BTS Ubud #2',
                'location_name' => 'Jl. Monkey Forest, Ubud',
                'latitude'      => -8.5069,
                'longitude'     => 115.2625,
                'status'        => 'assigned',
                'assigned_to'   => $tech2->id,
                'assigned_by'   => $admin->id,
                'deadline'      => now()->addDays(5),
                'items'         => [
                    'Cek kondisi tower keseluruhan',
                    'Periksa kabel power',
                    'Cek perangkat radio',
                    'Periksa sistem alarm',
                    'Cek kondisi shelter',
                    'Periksa instalasi kabel',
                ],
            ],
        ];

        foreach ($inspections as $inspectionData) {
            $items = $inspectionData['items'];
            unset($inspectionData['items']);

            $inspection = Inspection::create($inspectionData);

            foreach ($items as $index => $label) {
                InspectionItem::create([
                    'id'            => Str::uuid(),
                    'inspection_id' => $inspection->id,
                    'label'         => $label,
                    'sort_order'    => $index,
                ]);
            }
        }
    }
}