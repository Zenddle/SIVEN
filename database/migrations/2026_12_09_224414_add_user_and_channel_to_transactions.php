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
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->onDelete('restrict');
            $table->enum('channel', ['pos', 'online'])->default('pos');
            $table->string('invoice_no')->unique()->nullable();

            $table->index(['user_id', 'created_at']);
            $table->index(['channel', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeignIdFor('User');
            $table->dropColumn(['user_id', 'channel', 'invoice_no']);
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['channel', 'created_at']);
        });
    }
};
