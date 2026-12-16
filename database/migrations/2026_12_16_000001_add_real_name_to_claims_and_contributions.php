<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `payer_name` stays the public-facing name (alias); `real_name` is only visible to the host/admin.
     */
    public function up(): void
    {
        Schema::table('bill_claims', function (Blueprint $table) {
            $table->string('real_name', 100)->nullable()->after('payer_name');
        });

        Schema::table('pool_contributions', function (Blueprint $table) {
            $table->string('real_name', 100)->nullable()->after('payer_name');
        });
    }

    public function down(): void
    {
        Schema::table('bill_claims', function (Blueprint $table) {
            $table->dropColumn('real_name');
        });

        Schema::table('pool_contributions', function (Blueprint $table) {
            $table->dropColumn('real_name');
        });
    }
};
