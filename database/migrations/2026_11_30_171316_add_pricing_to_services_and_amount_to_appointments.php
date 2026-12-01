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
        Schema::table('services', function (Blueprint $table) {
            // fixed = prezzo fisso, from = prezzo "a partire da", per_gram = prezzo al grammo
            $table->string('pricing')->default('fixed');
        });

        Schema::table('appointments', function (Blueprint $table) {
            // Importo realmente pagato, salvato quando si registra il pagamento.
            $table->decimal('amount', 8, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('pricing');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('amount');
        });
    }
};
