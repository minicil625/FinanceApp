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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('income')->default(0)->change();
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->unsignedBigInteger('amount')->change();
            $table->index(['user_id', 'expense_date'], 'expenses_user_date_idx');
            $table->index(['user_id', 'category', 'expense_date'], 'expenses_user_cat_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('expenses_user_date_idx');
            $table->dropIndex('expenses_user_cat_date_idx');
            $table->integer('amount')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->integer('income')->default(0)->change();
        });
    }
};
