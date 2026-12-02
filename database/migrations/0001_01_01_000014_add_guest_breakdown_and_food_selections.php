<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Guest breakdown + meal selections.
 *
 * Adds:
 *   - bookings.pwd_count / children_count / senior_count  (guest breakdown)
 *   - bookings.allergies                                  (free-text dietary notes)
 *   - booking_food_option                                 (chosen meal options)
 *
 * IMPORTANT — run as a superuser/owner (e.g. postgres) because this migration
 * issues GRANT / RLS statements:
 *     $env:DB_USERNAME='postgres'; php artisan migrate:fresh --seed
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('pwd_count')->default(0);
            $table->unsignedInteger('children_count')->default(0);
            $table->unsignedInteger('senior_count')->default(0);
            $table->text('allergies')->nullable();
        });

        // The special-category breakdown can never exceed the total guest count.
        DB::statement('
            ALTER TABLE bookings
            ADD CONSTRAINT bookings_guest_breakdown_check
            CHECK (pwd_count + children_count + senior_count <= guest_count);
        ');

        // Which on-site meal options a guest picked for their booking.
        Schema::create('booking_food_option', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->onDelete('cascade');
            $table->foreignId('food_option_id')->constrained('food_options')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['booking_id', 'food_option_id']);
        });

        // Privileges (mirrors 000012 — the app connects as app_user).
        DB::statement('GRANT ALL PRIVILEGES ON TABLE booking_food_option TO app_admin;');
        DB::statement('GRANT SELECT, INSERT, DELETE ON TABLE booking_food_option TO app_user;');
        DB::statement('GRANT SELECT ON TABLE booking_food_option TO report_viewer;');

        DB::statement('GRANT ALL ON ALL SEQUENCES IN SCHEMA public TO app_admin;');
        DB::statement('GRANT SELECT, USAGE ON ALL SEQUENCES IN SCHEMA public TO app_user;');

        // RLS on the pivot: a guest may only attach/detach meal options on
        // their own bookings.
        DB::statement('ALTER TABLE booking_food_option ENABLE ROW LEVEL SECURITY;');

        DB::statement("
            CREATE POLICY own_booking_food_option ON booking_food_option
            USING (
                current_user = 'app_admin'
                OR EXISTS (
                    SELECT 1 FROM bookings b
                    WHERE b.id = booking_food_option.booking_id
                      AND b.user_id = current_setting('app.user_id', true)::INTEGER
                )
            )
            WITH CHECK (
                current_user = 'app_admin'
                OR EXISTS (
                    SELECT 1 FROM bookings b
                    WHERE b.id = booking_food_option.booking_id
                      AND b.user_id = current_setting('app.user_id', true)::INTEGER
                )
            );
        ");
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS own_booking_food_option ON booking_food_option;');
        DB::statement('ALTER TABLE booking_food_option DISABLE ROW LEVEL SECURITY;');

        DB::statement('REVOKE ALL ON TABLE booking_food_option FROM app_admin, app_user, report_viewer;');

        DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_guest_breakdown_check;');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['pwd_count', 'children_count', 'senior_count', 'allergies']);
        });

        Schema::dropIfExists('booking_food_option');
    }
};
