<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Camp catalogue tables + booking / facility detail columns.
 *
 * Adds the guest-experience features requested for the camp:
 *   - facilitators      : staff assignable to a booking
 *   - food_options      : on-site meal options (attached per facility, pivot)
 *   - food_packages     : set meal bundles with per-head pricing
 *   - activities        : add-on activities a guest can attach to a booking
 *   - payment_methods   : the ways guests can pay (cash, GCash, bank transfer)
 *   - facilities.address / facilities.map_url  (Location)
 *   - bookings.guest_count, facilitator_id, food_package_id, payment_method_id
 *
 * IMPORTANT — run migrations as a superuser/owner (e.g. postgres), exactly as
 * for 000011, because this migration issues GRANT / ROLE statements:
 *     $env:DB_USERNAME='postgres'; php artisan migrate:fresh --seed
 *
 * The GRANTs/RLS for these tables live HERE (not in 000011) because 000011 runs
 * before these tables exist, so it cannot reference them.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------------------------------------------------------------
        // 1. Catalogue tables
        // ---------------------------------------------------------------
        Schema::create('facilitators', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->notNullable();
            $table->string('specialization', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('food_options', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->notNullable();
            $table->string('meal_type', 50)->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('food_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->notNullable();
            $table->text('description')->nullable();
            $table->text('inclusions')->nullable();
            $table->decimal('price_per_head', 10, 2)->default(0);
            $table->unsignedInteger('min_guests')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->notNullable();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique()->notNullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // ---------------------------------------------------------------
        // 2. Pivot tables
        // ---------------------------------------------------------------
        // Which on-site meals each facility offers.
        Schema::create('facility_food_option', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained('facilities')->onDelete('cascade');
            $table->foreignId('food_option_id')->constrained('food_options')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['facility_id', 'food_option_id']);
        });

        // Activities a guest has attached to a booking.
        Schema::create('booking_activity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->onDelete('cascade');
            $table->foreignId('activity_id')->constrained('activities')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['booking_id', 'activity_id']);
        });

        // ---------------------------------------------------------------
        // 3. New columns on existing tables
        // ---------------------------------------------------------------
        Schema::table('facilities', function (Blueprint $table) {
            $table->string('address', 255)->nullable();
            $table->string('map_url', 500)->nullable();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('guest_count')->default(1);
            $table->foreignId('facilitator_id')->nullable()->constrained('facilitators')->onDelete('set null');
            $table->foreignId('food_package_id')->nullable()->constrained('food_packages')->onDelete('set null');
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->onDelete('set null');
        });

        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_guest_count_check CHECK (guest_count > 0);');

        // ---------------------------------------------------------------
        // 4. Privileges (mirrors 000011 — the app connects as app_user)
        // ---------------------------------------------------------------
        $catalogTables = [
            'facilitators', 'food_options', 'food_packages', 'activities',
            'payment_methods', 'facility_food_option', 'booking_activity',
        ];

        foreach ($catalogTables as $table) {
            DB::statement("GRANT ALL PRIVILEGES ON TABLE {$table} TO app_admin;");
        }

        // app_user: read the catalogues, and attach activities to its own
        // bookings (INSERT/DELETE on the pivot; guarded by RLS below).
        DB::statement('GRANT SELECT ON TABLE facilitators, food_options, food_packages, activities, payment_methods, facility_food_option TO app_user;');
        DB::statement('GRANT SELECT, INSERT, DELETE ON TABLE booking_activity TO app_user;');

        // Sequences created by this migration were not covered by 000011's grant.
        DB::statement('GRANT ALL ON ALL SEQUENCES IN SCHEMA public TO app_admin;');
        DB::statement('GRANT SELECT, USAGE ON ALL SEQUENCES IN SCHEMA public TO app_user;');

        // report_viewer gets read-only access to the new tables too.
        DB::statement('GRANT SELECT ON TABLE facilitators, food_options, food_packages, activities, payment_methods, facility_food_option, booking_activity TO report_viewer;');

        // ---------------------------------------------------------------
        // 5. Row Level Security on the booking_activity pivot
        //    A guest may only attach/detach activities on their OWN bookings.
        // ---------------------------------------------------------------
        DB::statement('ALTER TABLE booking_activity ENABLE ROW LEVEL SECURITY;');

        DB::statement("
            CREATE POLICY own_booking_activity ON booking_activity
            USING (
                current_user = 'app_admin'
                OR EXISTS (
                    SELECT 1 FROM bookings b
                    WHERE b.id = booking_activity.booking_id
                      AND b.user_id = current_setting('app.user_id', true)::INTEGER
                )
            )
            WITH CHECK (
                current_user = 'app_admin'
                OR EXISTS (
                    SELECT 1 FROM bookings b
                    WHERE b.id = booking_activity.booking_id
                      AND b.user_id = current_setting('app.user_id', true)::INTEGER
                )
            );
        ");
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS own_booking_activity ON booking_activity;');
        DB::statement('ALTER TABLE booking_activity DISABLE ROW LEVEL SECURITY;');

        DB::statement('REVOKE ALL ON TABLE facilitators, food_options, food_packages, activities, payment_methods, facility_food_option, booking_activity FROM app_admin, app_user, report_viewer;');

        DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_guest_count_check;');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['facilitator_id']);
            $table->dropForeign(['food_package_id']);
            $table->dropForeign(['payment_method_id']);
            $table->dropColumn(['guest_count', 'facilitator_id', 'food_package_id', 'payment_method_id']);
        });

        Schema::table('facilities', function (Blueprint $table) {
            $table->dropColumn(['address', 'map_url']);
        });

        Schema::dropIfExists('booking_activity');
        Schema::dropIfExists('facility_food_option');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('food_packages');
        Schema::dropIfExists('food_options');
        Schema::dropIfExists('facilitators');
    }
};
