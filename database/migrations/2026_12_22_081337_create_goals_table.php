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
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->decimal('starting_weight_kg', 5, 2);
            $table->timestamps();

            $table->index(['user_id', 'started_on']);
        });

        // The schema builder has no partial indexes. This syntax works on PostgreSQL and SQLite.
        DB::statement('CREATE UNIQUE INDEX goals_one_active_per_user ON goals (user_id) WHERE ended_on IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};
