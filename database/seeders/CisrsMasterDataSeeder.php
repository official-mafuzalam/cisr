<?php

namespace Database\Seeders;

use App\Enums\CategoryType;
use App\Enums\LocationType;
use App\Enums\Priority;
use App\Models\Category;
use App\Models\Department;
use App\Models\Location;
use Illuminate\Database\Seeder;

class CisrsMasterDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            'IT' => [
                'name' => 'IT Support',
                'categories' => [
                    ['WiFi or network problem', 24],
                    ['Lab computer fault', 48],
                    ['Portal or email account', 24],
                ],
            ],
            'EST' => [
                'name' => 'Estate and Maintenance',
                'categories' => [
                    ['Electrical fault', 24],
                    ['Plumbing or washroom', 24],
                    ['Classroom furniture repair', 72],
                    ['Cleanliness', 24],
                ],
            ],
            'HOST' => [
                'name' => 'Hostel',
                'categories' => [
                    ['Room maintenance', 48],
                    ['Mess or food quality', 48],
                ],
            ],
            'LIB' => [
                'name' => 'Library',
                'categories' => [
                    ['Book or resource request', 72],
                    ['Reading room issue', 48],
                ],
            ],
            'SEC' => [
                'name' => 'Security',
                'categories' => [
                    ['Safety concern', 4, Priority::Urgent],
                    ['Lost and found', 48],
                ],
            ],
            'ACAD' => [
                'name' => 'Academic Office',
                'categories' => [
                    ['Transcript or certificate request', 120],
                    ['ID card reissue', 120],
                ],
            ],
            'TRANS' => [
                'name' => 'Transport',
                'categories' => [
                    ['Bus schedule issue', 48],
                    ['Vehicle problem', 24],
                ],
            ],
        ];

        foreach ($departments as $code => $data) {
            $department = Department::updateOrCreate(
                ['code' => $code],
                ['name' => $data['name'], 'is_active' => true],
            );

            foreach ($data['categories'] as $categoryData) {
                [$name, $slaHours] = $categoryData;

                Category::updateOrCreate(
                    ['department_id' => $department->id, 'name' => $name],
                    [
                        'type' => CategoryType::Both,
                        'default_priority' => $categoryData[2] ?? Priority::Medium,
                        'sla_hours' => $slaHours,
                        'is_active' => true,
                    ],
                );
            }
        }

        $building = Location::updateOrCreate(
            ['name' => 'Academic Building A', 'parent_id' => null],
            ['type' => LocationType::Building, 'is_active' => true],
        );

        Location::updateOrCreate(
            ['name' => 'Room 304', 'parent_id' => $building->id],
            ['type' => LocationType::Other, 'is_active' => true],
        );

        Location::updateOrCreate(
            ['name' => 'Main Ground', 'parent_id' => null],
            ['type' => LocationType::Ground, 'is_active' => true],
        );
    }
}
