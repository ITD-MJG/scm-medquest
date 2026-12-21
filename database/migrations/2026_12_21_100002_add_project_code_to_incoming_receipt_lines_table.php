<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incoming_receipt_lines', function (Blueprint $table) {
            $table->string('project_code')->nullable()->after('product_description');
        });
    }

    public function down(): void
    {
        Schema::table('incoming_receipt_lines', function (Blueprint $table) {
            $table->dropColumn('project_code');
        });
    }
};
