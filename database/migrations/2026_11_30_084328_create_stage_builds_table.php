<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stage_builds', function (Blueprint $table) {
            $table->id();
            // The workspace data of one BUILD step
            $table->foreignId('stage_id')->unique()->constrained('stages')->cascadeOnDelete();

            $table->json('instructions_en');
            $table->json('instructions_ar');

            $table->text('starter_html')->nullable();
            $table->text('starter_css')->nullable();
            $table->text('starter_js')->nullable();

            // The editor tabs of this stage, in order; a tab that is not listed does not exist
            $table->json('tabs')->default(new Expression("('[\"html\",\"css\",\"js\"]')"));
            $table->enum('mode', ['document', 'fragment'])->default('fragment');
            $table->boolean('include_in_site')->default(true);

            // { html: [...], css: [...], js: [...] } — see App\Services\StageBuildVerifier
            $table->json('checks');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_builds');
    }
};
