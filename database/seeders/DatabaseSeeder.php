<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\BlackoutDate;
use App\Models\Booking;
use App\Models\BookingStatusLog;
use App\Models\Facilitator;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\FoodOption;
use App\Models\FoodPackage;
use App\Models\OperatingHour;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement("SELECT set_config('app.user_id', '1', false);");

        // ---------------------------------------------------------------
        // Reference data (roles + facility types)
        // ---------------------------------------------------------------
        Role::create(['name' => 'app_admin', 'description' => 'Full DML access on all tables']);
        Role::create(['name' => 'app_user', 'description' => 'Standard user - book and view facilities']);
        Role::create(['name' => 'report_viewer', 'description' => 'Read-only access for reporting']);

        FacilityType::create(['name' => 'Swimming Pool', 'description' => 'Pools for swimming and water activities']);
        FacilityType::create(['name' => 'Function Hall', 'description' => 'Auditorium, session halls, and dining halls for events']);
        FacilityType::create(['name' => 'Cabin / Accommodation', 'description' => 'Cabins and dormitories for overnight stays']);
        FacilityType::create(['name' => 'Sports Facility', 'description' => 'Basketball courts, soccer field, and open play areas']);
        FacilityType::create(['name' => 'Camp Grounds', 'description' => 'Tenting, grilling, and bonfire areas']);
        FacilityType::create(['name' => 'Riverside', 'description' => 'River-based adventure activities']);

        $adminRole = Role::where('name', 'app_admin')->first();
        $userRole = Role::where('name', 'app_user')->first();
        $reportRole = Role::where('name', 'report_viewer')->first();

        $admin = User::create([
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin@pup.edu.ph',
            'password' => Hash::make('admin123'),
            'role_id' => $adminRole->id,
        ]);

        $reportViewer = User::create([
            'first_name' => 'Report',
            'last_name' => 'Viewer',
            'email' => 'report@pup.edu.ph',
            'password' => Hash::make('report123'),
            'role_id' => $reportRole->id,
        ]);

        $users = collect();
        $names = [
            ['Juan', 'Dela Cruz', 'juan.delacruz@gmail.com'],
            ['Maria', 'Santos', 'maria.santos@gmail.com'],
            ['Ana', 'Reyes', 'ana.reyes@gmail.com'],
            ['Carlo', 'Fernandez', 'carlo.fernandez@gmail.com'],
            ['Liza', 'Ramos', 'liza.ramos@gmail.com'],
            ['Miguel', 'Torres', 'miguel.torres@gmail.com'],
        ];

        foreach ($names as [$fn, $ln, $email]) {
            $users->push(User::create([
                'first_name' => $fn,
                'last_name' => $ln,
                'email' => $email,
                'password' => Hash::make('password123'),
                'role_id' => $userRole->id,
            ]));
        }

        // ---------------------------------------------------------------
        // Camp catalogues
        // ---------------------------------------------------------------
        $facilitatorRecords = collect([
            ['Mark Villanueva',  'Camp Counselor',      '0917-100-0001', 'mark.villanueva@wolphilippines.org'],
            ['Grace Bautista',   'Camp Nurse',          '0917-100-0002', 'grace.bautista@wolphilippines.org'],
            ['Paolo Mendoza',    'Sports Coach',        '0917-100-0003', 'paolo.mendoza@wolphilippines.org'],
            ['Rhea Castillo',    'Activities Coordinator', '0917-100-0004', 'rhea.castillo@wolphilippines.org'],
            ['Daniel Aguirre',   'Worship Leader',      '0917-100-0005', 'daniel.aguirre@wolphilippines.org'],
            ['Nina Salazar',     'Dining Supervisor',   '0917-100-0006', 'nina.salazar@wolphilippines.org'],
        ])->map(fn ($f) => Facilitator::create([
            'name' => $f[0],
            'specialization' => $f[1],
            'phone' => $f[2],
            'email' => $f[3],
            'is_active' => true,
        ]));

        // On-site meals (dining hall + snack shack). Meal prices are bundled into
        // the packages, so a per-item price is not published by the client.
        $foodOptionRecords = collect([
            ['Managed Buffet Meal',      'Buffet', 0.00, 'Camp-managed buffet served in the Dining Hall (included in the day tour and overnight packages).'],
            ['Snack Shack Bites',        'Snack',  0.00, 'Light bites and refreshments from the Snack Shack.'],
            ['Grilled Hotdogs & S\'mores', 'Snack', 0.00, 'Outdoor grilling set for tenting and bonfire nights.'],
            ['Welcome Refreshment',      'Snack',  0.00, 'Welcome drink served on arrival.'],
        ])->map(fn ($o) => FoodOption::create([
            'name' => $o[0],
            'meal_type' => $o[1],
            'price' => $o[2],
            'description' => $o[3],
            'is_active' => true,
        ]));

        // Published packages (Standard Group Rate, under 120 people) — rates as of Nov 04, 2025.
        $foodPackageRecords = collect([
            ['Day Tour Package 1',      200.00,  1, 'Day tour 8AM-5PM: swimming pool, non-AC gather area/session hall, and sports equipment.'],
            ['Day Tour Package 2',      490.00,  1, 'Day tour 8AM-5PM with managed lunch buffet, swimming pool, session hall, and sports equipment.'],
            ['Overnight Non-AC Dorm',  1275.00,  1, 'Non-AC accommodation with beddings (9AM-8AM or 2PM-1PM), 3 managed buffet meals, swimming pool, session hall, sports equipment.'],
            ['Overnight AC Dorm',      1665.00,  1, 'AC accommodation with beddings (9AM-8AM or 2PM-1PM), 3 managed buffet meals, swimming pool, session hall, sports equipment.'],
            ['Outdoor Package 1',       450.00,  1, 'Tenting & grilling area (2PM-1PM), swimming pool, sports equipment, and 1 bonfire pack. No meals.'],
            ['Outdoor Package 2',      1285.00,  1, 'Tenting & grilling area (2PM-1PM), 3 managed buffet meals, swimming pool, sports equipment, and 1 bonfire pack.'],
            ['Executive Room Package', 1275.00,  1, 'Air-conditioned executive room (fridge, water dispenser, kettle, towels, hot/cold shower) plus P2,500 per room per night. Includes 3 buffet meals.'],
        ])->map(fn ($p) => FoodPackage::create([
            'name' => $p[0],
            'price_per_head' => $p[1],
            'min_guests' => $p[2],
            'inclusions' => $p[3],
            'description' => 'Package inclusion: '.$p[3],
            'is_active' => true,
        ]));

        // Outdoor / riverside activities. Rates are published only for the
        // zipline and 360 swing; riverside activities are quoted on request.
        $activityRecords = collect([
            ['Zipline',          90.00,  2, 'Adrenaline zipline across the camp. Minimum 20 pax; weather-dependent.'],
            ['360-Degree Swing', 75.00,  2, 'Thrilling 360-degree swing. Minimum 5 pax; weather-dependent.'],
            ['ATV Ride',          0.00, 30, 'Riverside Adventure Camp ATV ride. Rate on request.'],
            ['River Tubing',      0.00, 60, 'Riverside tubing adventure. Rate on request.'],
            ['Kayaking',          0.00, 60, 'Kayak along the river. Rate on request.'],
            ['Bonfire Night',     0.00, 90, 'Evening bonfire (a bonfire pack is included in the outdoor packages).'],
        ])->map(fn ($a) => Activity::create([
            'name' => $a[0],
            'price' => $a[1],
            'duration_minutes' => $a[2],
            'description' => $a[3],
            'is_active' => true,
        ]));

        // Payment options as documented by the client: online payment during
        // pre-registration, or cash on the first day of camp.
        $paymentMethodRecords = collect([
            ['Online Payment', 'Pay through the secure payment link provided during online pre-registration (recommended to secure your slot).'],
            ['Cash on Arrival', 'Settle the balance at the camp office on the first day of your stay.'],
        ])->map(fn ($m) => PaymentMethod::create([
            'name' => $m[0],
            'instructions' => $m[1],
            'is_active' => true,
        ]));

        // ---------------------------------------------------------------
        // Facilities (+ address / map link, and on-site food options)
        // ---------------------------------------------------------------
        $campAddress = 'Brgy. Perez, Calauan, Laguna 4012';
        $campMapUrl = 'https://goo.gl/maps/4txw5UAfcFvcAY4h6';

        $facilityTypeIds = FacilityType::pluck('id', 'name');

        // Photo paths point at /public/images/facilities/<slug>.jpg. The files
        // are supplied by the camp; until they are dropped in, the UI renders a
        // branded gradient placeholder (Facility::getImageUrlAttribute()).
        $facilities = [
            ['name' => 'Main Swimming Pool',        'type' => 'Swimming Pool',          'location' => 'Pool Area',        'capacity' => 120, 'image' => 'main-swimming-pool'],
            ['name' => 'Soccer Field',              'type' => 'Sports Facility',        'location' => 'Sports Area',      'capacity' => 100, 'image' => 'soccer-field'],
            ['name' => 'Basketball Court (Covered)', 'type' => 'Sports Facility',        'location' => 'Sports Area',      'capacity' => 50,  'image' => 'basketball-court-covered'],
            ['name' => 'Basketball Court (Outdoor)', 'type' => 'Sports Facility',        'location' => 'Sports Area',      'capacity' => 50,  'image' => 'basketball-court-outdoor'],
            ['name' => 'Playground',                'type' => 'Camp Grounds',           'location' => 'Camp Grounds',     'capacity' => 30,  'image' => 'playground'],
            ['name' => 'Amphitheater',              'type' => 'Function Hall',          'location' => 'Camp Grounds',     'capacity' => 250, 'image' => 'amphitheater'],
            ['name' => 'Dining Hall',               'type' => 'Function Hall',          'location' => 'Main Building',    'capacity' => 300, 'image' => 'dining-hall'],
            ['name' => 'Auditorium',                'type' => 'Function Hall',          'location' => 'Multifunction Hall', 'capacity' => 400, 'image' => 'auditorium'],
            ['name' => 'Upper Hall',                'type' => 'Function Hall',          'location' => 'Multifunction Hall', 'capacity' => 150, 'image' => 'upper-hall'],
            ['name' => 'Standard Cabin',            'type' => 'Cabin / Accommodation',  'location' => 'Cabin Area',       'capacity' => 12,  'image' => 'standard-cabin'],
            ['name' => 'Executive Cabin',           'type' => 'Cabin / Accommodation',  'location' => 'Cabin Area',       'capacity' => 6,   'image' => 'executive-cabin'],
            ['name' => 'Riverside Cottage',         'type' => 'Riverside',              'location' => 'Riverside',        'capacity' => 10,  'image' => 'riverside-cottage'],
            ['name' => 'Tenting Area',              'type' => 'Camp Grounds',           'location' => 'Riverside',        'capacity' => 100, 'image' => 'tenting-area'],
            ['name' => 'Snack Shack',               'type' => 'Camp Grounds',           'location' => 'Camp Grounds',     'capacity' => 40,  'image' => 'snack-shack'],
        ];

        $facilityRecords = collect();
        foreach ($facilities as $f) {
            $facilityRecords->push(Facility::create([
                'name' => $f['name'],
                'facility_type_id' => $facilityTypeIds[$f['type']],
                'location' => $f['location'],
                'address' => $campAddress,
                'map_url' => $campMapUrl,
                'image' => 'images/facilities/'.$f['image'].'.jpg',
                'capacity' => $f['capacity'],
                'is_active' => true,
                'notes' => "Standard {$f['type']} facility.",
            ]));
        }

        // Attach 2–4 on-site meal options to each facility.
        $foodOptionIds = $foodOptionRecords->pluck('id');
        foreach ($facilityRecords as $facility) {
            $facility->foodOptions()->sync($foodOptionIds->random(random_int(2, 4))->all());
        }

        foreach ($facilityRecords as $facility) {
            for ($dow = 1; $dow <= 7; $dow++) {
                OperatingHour::create([
                    'facility_id' => $facility->id,
                    'day_of_week' => $dow,
                    'open_time' => '06:00:00',
                    'close_time' => '22:00:00',
                ]);
            }
        }

        BlackoutDate::create([
            'blackout_date' => Carbon::today()->addDays(30),
            'is_global' => true,
            'reason' => 'Camp-wide Annual Maintenance Day',
        ]);
        BlackoutDate::create([
            'facility_id' => $facilityRecords[9]->id,
            'blackout_date' => Carbon::today()->addDays(7),
            'is_global' => false,
            'reason' => 'Standard Cabin Deep Cleaning',
        ]);

        $facilitatorIds = $facilitatorRecords->pluck('id');
        $foodPackageIds = $foodPackageRecords->pluck('id');
        $paymentMethodIds = $paymentMethodRecords->pluck('id');
        $activityIds = $activityRecords->pluck('id');

        $bookingCount = 0;
        $now = Carbon::now();

        for ($i = 0; $i < 30; $i++) {
            $user = $users->random();
            $facility = $facilityRecords->random();
            $dayOffset = random_int(0, 14);
            $startHour = random_int(8, 16);

            $start = (clone $now)->addDays($dayOffset)->hour($startHour)->minute(0)->second(0);
            $end = (clone $start)->addHours(random_int(1, 3));

            $status = match (random_int(0, 3)) {
                0 => Booking::STATUS_PENDING,
                1 => Booking::STATUS_APPROVED,
                2 => Booking::STATUS_REJECTED,
                default => Booking::STATUS_CANCELLED,
            };

            DB::statement("SELECT set_config('app.user_id', ?, false)", [(string) $user->id]);

            try {
                $booking = Booking::create([
                    'user_id' => $user->id,
                    'facility_id' => $facility->id,
                    'start_time' => $start,
                    'end_time' => $end,
                    'purpose' => [
                        'Youth Summer Camp',
                        'Church Retreat',
                        'Family Reunion',
                        'Barkada Getaway',
                        'Soccer Clinic',
                        'Leadership Seminar',
                    ][random_int(0, 5)],
                    'guest_count' => random_int(1, min($facility->capacity, 25)),
                    'facilitator_id' => random_int(0, 1) ? $facilitatorIds->random() : null,
                    'food_package_id' => random_int(0, 1) ? $foodPackageIds->random() : null,
                    'payment_method_id' => random_int(0, 1) ? $paymentMethodIds->random() : null,
                    'status' => $status,
                    'admin_remarks' => $status === Booking::STATUS_REJECTED
                        ? 'Schedule conflicts with prior reservation.'
                        : null,
                ]);

                if (random_int(0, 1)) {
                    $booking->activities()->sync($activityIds->random(random_int(1, 3))->all());
                }

                $bookingCount++;
            } catch (\Exception $e) {
                // Skip conflicts from exclusion constraint
                continue;
            }
        }

        DB::statement('RESET app.user_id;');

        $this->command->info('Seeded:');
        $this->command->info('  - Users: '.User::count());
        $this->command->info('  - Facilities: '.Facility::count());
        $this->command->info('  - Facilitators: '.Facilitator::count());
        $this->command->info('  - Food options: '.FoodOption::count());
        $this->command->info('  - Food packages: '.FoodPackage::count());
        $this->command->info('  - Activities: '.Activity::count());
        $this->command->info('  - Payment methods: '.PaymentMethod::count());
        $this->command->info('  - Operating hours: '.OperatingHour::count());
        $this->command->info('  - Blackout dates: '.BlackoutDate::count());
        $this->command->info("  - Bookings (no conflicts): {$bookingCount}");
        $this->command->info('  - Status logs: '.BookingStatusLog::count());
    }
}
