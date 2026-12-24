<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional "make it yours" steps of a workspace (a picture, for example): shown under the to-do list, never
 * checked, never counted. {"html": [{"en": "...", "ar": "..."}], "css": [...]}
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stage_builds', function (Blueprint $table) {
            $table->json('extras')->nullable()->after('checks');
        });
    }

    public function down(): void
    {
        Schema::table('stage_builds', function (Blueprint $table) {
            $table->dropColumn('extras');
        });
    }
};
