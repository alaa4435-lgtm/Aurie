<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Up to 4 certificates a learner pins on their profile's Overview; pinned_at keeps the order they were pinned in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->boolean('pinned')->default(false)->after('issued_at');
            $table->timestamp('pinned_at')->nullable()->after('pinned');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropColumn(['pinned', 'pinned_at']);
        });
    }
};
