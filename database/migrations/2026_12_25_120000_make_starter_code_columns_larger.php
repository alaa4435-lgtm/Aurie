<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The admin may save 100 KB of starter code per file; a TEXT column holds only 64 KB.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stage_builds', function (Blueprint $table) {
            $table->mediumText('starter_html')->nullable()->change();
            $table->mediumText('starter_css')->nullable()->change();
            $table->mediumText('starter_js')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('stage_builds', function (Blueprint $table) {
            $table->text('starter_html')->nullable()->change();
            $table->text('starter_css')->nullable()->change();
            $table->text('starter_js')->nullable()->change();
        });
    }
};
