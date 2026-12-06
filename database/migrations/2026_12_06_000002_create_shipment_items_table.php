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
        if (! Schema::hasTable('shipment_items')) {
            Schema::create('shipment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
                $table->string('item_name');
                $table->string('sku', 100)->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->decimal('weight', 10, 2)->nullable();
                $table->decimal('volume', 10, 2)->nullable();
                $table->text('description')->nullable();
                $table->timestamps();

                $table->index('shipment_id', 'shipment_items_shipment_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_items');
    }
};
