<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('slug', 60);
            $table->string('color', 20)->default('blue');
            $table->string('icon', 30)->default('tag');
            $table->unsignedTinyInteger('budget_percentage')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'slug']);
            $table->index(['user_id', 'sort_order']);
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('category_id')
                ->nullable()
                ->after('details')
                ->constrained('categories')
                ->nullOnDelete();

            // Replace rigid 4-value ENUM with flexible string slug so custom categories work cleanly
            $table->string('category', 60)->default('food')->change();
            $table->index(['user_id', 'category_id', 'expense_date'], 'expenses_user_catid_date_idx');
        });

        // Backfill default categories for any existing users and link existing expenses
        $now = now();
        $users = DB::table('users')->get();

        foreach ($users as $user) {
            $defaults = [
                ['slug' => 'transportation', 'name' => 'Transportation',   'color' => 'purple', 'icon' => 'transport',     'pct' => (int) ($user->budget_transportation ?? 20), 'sort' => 1],
                ['slug' => 'food',           'name' => 'Food & Dining',    'color' => 'green',  'icon' => 'food',          'pct' => (int) ($user->budget_food ?? 35),           'sort' => 2],
                ['slug' => 'home_utilities', 'name' => 'Home & Utilities', 'color' => 'orange', 'icon' => 'home',          'pct' => (int) ($user->budget_home_utilities ?? 30), 'sort' => 3],
                ['slug' => 'entertainment',  'name' => 'Entertainment',    'color' => 'pink',   'icon' => 'entertainment', 'pct' => (int) ($user->budget_entertainment ?? 15),  'sort' => 4],
            ];

            foreach ($defaults as $def) {
                $catId = DB::table('categories')->insertGetId([
                    'user_id' => $user->id,
                    'name' => $def['name'],
                    'slug' => $def['slug'],
                    'color' => $def['color'],
                    'icon' => $def['icon'],
                    'budget_percentage' => $def['pct'],
                    'sort_order' => $def['sort'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('expenses')
                    ->where('user_id', $user->id)
                    ->where('category', $def['slug'])
                    ->update(['category_id' => $catId]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('expenses_user_catid_date_idx');
            $table->dropConstrainedForeignId('category_id');
        });

        Schema::dropIfExists('categories');
    }
};
