<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** How many people are coming (1–4, where 4 means "4 or more") and the buyer's optional note, kept with the visit. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_visits', function (Blueprint $table) {
            $table->unsignedSmallInteger('visitor_count')->nullable();
            $table->index(['project_id', 'preferred_date']);
        });
        DB::statement('ALTER TABLE site_visits ADD CONSTRAINT site_visits_visitor_count_check CHECK (visitor_count IS NULL OR visitor_count BETWEEN 1 AND 4)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE site_visits DROP CONSTRAINT IF EXISTS site_visits_visitor_count_check');
        Schema::table('site_visits', function (Blueprint $table) {
            $table->dropIndex(['project_id', 'preferred_date']);
            $table->dropColumn('visitor_count');
        });
    }
};
