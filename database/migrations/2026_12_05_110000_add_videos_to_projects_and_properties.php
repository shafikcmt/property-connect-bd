<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Several videos per project or property: each item has a title and a YouTube/Vimeo link and/or an uploaded file. The old single link keeps working. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['projects', 'properties'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->json('videos')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['projects', 'properties'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('videos'));
        }
    }
};
