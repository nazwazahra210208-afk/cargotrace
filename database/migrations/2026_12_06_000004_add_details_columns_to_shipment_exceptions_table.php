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
        Schema::table('shipment_exceptions', function (Blueprint $table) {
            if (! Schema::hasColumn('shipment_exceptions', 'description')) {
                $table->text('description')->nullable()->after('status');
            }
            if (! Schema::hasColumn('shipment_exceptions', 'resolution_notes')) {
                $table->text('resolution_notes')->nullable()->after('description');
            }
            if (! Schema::hasColumn('shipment_exceptions', 'reported_by')) {
                $table->foreignId('reported_by')->nullable()->after('resolution_notes')->constrained('users')->nullOnDelete();
            }

            $table->index(['shipment_id', 'status'], 'shipment_exceptions_shipment_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipment_exceptions', function (Blueprint $table) {
            $table->dropIndex('shipment_exceptions_shipment_status_idx');

            if (Schema::hasColumn('shipment_exceptions', 'reported_by')) {
                $table->dropConstrainedForeignId('reported_by');
            }
            foreach (['description', 'resolution_notes'] as $column) {
                if (Schema::hasColumn('shipment_exceptions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
