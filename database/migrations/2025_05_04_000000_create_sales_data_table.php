<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_data', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->unsignedTinyInteger('day_of_week');
            $table->unsignedTinyInteger('day_of_month');
            $table->boolean('has_event')->default(false);
            $table->decimal('rainfall_mm', 6, 1)->default(0);
            $table->unsignedInteger('sales_qty')->default(0);
            $table->timestamps();

            $table->index('date');
            $table->index('has_event');
            $table->index('rainfall_mm');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_data');
    }
};
