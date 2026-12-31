<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('type', 20)->default('cash'); // cash | bank | ewallet
            $table->bigInteger('balance')->default(0);
            $table->string('color', 20)->default('blue');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });

        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
            $table->string('source', 120);
            $table->unsignedBigInteger('amount');
            $table->date('income_date');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'income_date']);
        });

        Schema::create('wallet_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->foreignId('to_wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->date('transfer_date');
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'transfer_date']);
        });

        Schema::create('recurring_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
            $table->string('title', 120);
            $table->text('details')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('frequency', 20)->default('monthly'); // daily | weekly | monthly | yearly
            $table->date('next_due_date');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_processed_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'next_due_date']);
            $table->index(['user_id', 'next_due_date']);
        });

        Schema::create('savings_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedBigInteger('target_amount');
            $table->unsignedBigInteger('current_amount')->default(0);
            $table->date('target_date')->nullable();
            $table->string('color', 20)->default('green');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'target_date']);
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('wallet_id')
                ->nullable()
                ->after('category_id')
                ->constrained('wallets')
                ->nullOnDelete();
            $table->index(['user_id', 'wallet_id']);
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'wallet_id']);
            $table->dropConstrainedForeignId('wallet_id');
        });

        Schema::dropIfExists('savings_goals');
        Schema::dropIfExists('recurring_expenses');
        Schema::dropIfExists('wallet_transfers');
        Schema::dropIfExists('incomes');
        Schema::dropIfExists('wallets');
    }
};
