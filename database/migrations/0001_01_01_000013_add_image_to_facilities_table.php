<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a photo path to facilities so the listing/detail pages can show real
 * imagery. The value is a path relative to /public (e.g.
 * "images/facilities/main-swimming-pool.jpg").
 *
 * The column is nullable on purpose: the UI falls back to a branded
 * placeholder when no photo has been uploaded yet, so dropping files into
 * public/images/facilities is enough to light them up.
 *
 * GRANTs are inherited from the table-level grants created in 000011, so no
 * extra privileges are required here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->string('image', 255)->nullable()->after('map_url');
        });
    }

    public function down(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->dropColumn('image');
        });
    }
};
