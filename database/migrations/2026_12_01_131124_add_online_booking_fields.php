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
        Schema::table('customers', function (Blueprint $table) {
            // Quando il cliente ha accettato l'informativa privacy (prenotazione online).
            $table->timestamp('privacy_accepted_at')->nullable();
        });

        Schema::table('appointments', function (Blueprint $table) {
            // "salone" = inserito dallo staff, "online" = richiesto dal cliente.
            $table->string('source')->default('salone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('privacy_accepted_at');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
