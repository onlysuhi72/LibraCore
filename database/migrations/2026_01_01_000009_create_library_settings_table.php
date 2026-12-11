<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('borrowing_limit')->default(5);
            $table->unsignedSmallInteger('borrowing_period_days')->default(14);
            $table->unsignedTinyInteger('max_renewals')->default(1);
            $table->decimal('fine_per_day', 8, 2)->default(5.00);
            $table->unsignedTinyInteger('grace_period_days')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_settings');
    }
};
