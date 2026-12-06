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
        Schema::table('tracking_events', function (Blueprint $table) {
            if (! Schema::hasColumn('tracking_events', 'occurred_at')) {
                $table->timestamp('occurred_at')->nullable()->after('description');
            }
            if (! Schema::hasColumn('tracking_events', 'is_exception')) {
                $table->boolean('is_exception')->default(false)->after('occurred_at');
            }

            $table->index(['shipment_id', 'occurred_at'], 'tracking_events_shipment_occurred_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tracking_events', function (Blueprint $table) {
            $table->dropIndex('tracking_events_shipment_occurred_idx');

            foreach (['occurred_at', 'is_exception'] as $column) {
                if (Schema::hasColumn('tracking_events', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
