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
        Schema::table('shipments', function (Blueprint $table) {
            if (! Schema::hasColumn('shipments', 'estimated_arrival_at')) {
                $table->timestamp('estimated_arrival_at')->nullable()->after('expected_arrival_date');
            }
            if (! Schema::hasColumn('shipments', 'actual_arrival_at')) {
                $table->timestamp('actual_arrival_at')->nullable()->after('estimated_arrival_at');
            }
            if (! Schema::hasColumn('shipments', 'is_delayed')) {
                $table->boolean('is_delayed')->default(false)->after('status');
            }
            if (! Schema::hasColumn('shipments', 'delay_hours')) {
                $table->unsignedInteger('delay_hours')->default(0)->after('is_delayed');
            }
            if (! Schema::hasColumn('shipments', 'delay_severity')) {
                $table->string('delay_severity', 20)->nullable()->after('delay_hours');
            }
            if (! Schema::hasColumn('shipments', 'delay_reason')) {
                $table->string('delay_reason', 500)->nullable()->after('delay_severity');
            }

            $table->index('status', 'shipments_status_idx');
            $table->index('expected_arrival_date', 'shipments_expected_arrival_idx');
            $table->index('is_delayed', 'shipments_is_delayed_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropIndex('shipments_status_idx');
            $table->dropIndex('shipments_expected_arrival_idx');
            $table->dropIndex('shipments_is_delayed_idx');

            $columns = [
                'estimated_arrival_at',
                'actual_arrival_at',
                'is_delayed',
                'delay_hours',
                'delay_severity',
                'delay_reason',
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('shipments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
