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
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            // Empty for a starter exercise, which everyone can use.
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->boolean('is_bodyweight')->default(false);
            $table->timestamps();
        });

        // The schema builder has no indexes on expressions. This syntax works on PostgreSQL and SQLite.
        DB::statement('CREATE UNIQUE INDEX exercises_one_name_per_user ON exercises (user_id, lower(name))');

        $this->addStarterExercises();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }

    private function addStarterExercises(): void
    {
        $bodyweight = ['Pull-up', 'Chin-up', 'Dip'];

        $names = [
            ...$bodyweight,
            // Chest and shoulders
            'Bench Press', 'Incline Bench Press', 'Incline Dumbbell Press', 'Dumbbell Bench Press', 'Chest Press Machine',
            'Cable Fly', 'Pec Deck', 'Overhead Press', 'Dumbbell Shoulder Press', 'Lateral Raise', 'Rear Delt Fly', 'Face Pull',
            // Back
            'Lat Pulldown', 'Single-arm Lat Pulldown', 'Barbell Row', 'T-Bar Row', 'Seated Cable Row', 'Dumbbell Row', 'Deadlift', 'Shrug',
            // Legs
            'Romanian Deadlift', 'Squat', 'Hack Squat', 'Leg Press', 'Bulgarian Split Squat', 'Leg Extension', 'Leg Curl', 'Hip Thrust', 'Calf Raise',
            // Arms
            'Barbell Curl', 'Dumbbell Curl', 'Hammer Curl', 'Preacher Curl', 'Triceps Pushdown', 'Overhead Triceps Extension', 'Skull Crusher',
        ];

        DB::table('exercises')->insert(array_map(fn (string $name): array => [
            'name' => $name,
            'is_bodyweight' => in_array($name, $bodyweight, true),
            'created_at' => now(),
            'updated_at' => now(),
        ], $names));
    }
};
