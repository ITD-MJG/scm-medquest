<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incoming_receipts', function (Blueprint $table) {
            $table->foreignId('principal_id')->nullable()->after('carrier_id')->constrained('principals')->nullOnDelete();
        });

        Schema::table('incoming_receipts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::dropIfExists('suppliers');
    }

    public function down(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->uuid('supplierId')->unique();
            $table->string('name');
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('incoming_receipts', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('carrier_id')->constrained('suppliers')->nullOnDelete();
            $table->dropConstrainedForeignId('principal_id');
        });
    }
};
