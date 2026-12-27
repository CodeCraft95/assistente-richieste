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
        Schema::table('customer_requests', function (Blueprint $table) {
            $table->string('status', 20)->default('nuova');
            $table->index(['created_at', 'id']);
            $table->index(['status', 'created_at', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_requests', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at', 'id']);
            $table->dropIndex(['created_at', 'id']);
            $table->dropColumn('status');
        });
    }
};
