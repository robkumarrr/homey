<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Families that already exist were all made in
     * Toronto, so they start there (ADR 0013).
     */
    public function up(): void
    {
        Schema::table('families', function (Blueprint $table) {
            $table->string('timezone')->default('America/Toronto')->after('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('families', function (Blueprint $table) {
            $table->dropColumn('timezone');
        });
    }
};
