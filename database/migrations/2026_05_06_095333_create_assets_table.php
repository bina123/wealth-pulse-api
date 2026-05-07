<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 20)->unique();    // RELIANCE, TCS, NIFTY50
            $table->string('name');                     // "Reliance Industries Ltd"
            $table->string('asset_class', 30);          // EQUITY, MUTUAL_FUND, GOLD, BOND
            $table->string('currency', 3)->default('INR');
            $table->decimal('current_price', 15, 2);    // last known price
            $table->timestamp('price_updated_at')->nullable();
            $table->timestamps();

            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
