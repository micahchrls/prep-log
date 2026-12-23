<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The main group of each starter exercise, and the groups that help. Which these are is a judgement call.
     */
    private const array GROUPS = [
        'Pull-up' => ['lats', 'upper_back', 'biceps'],
        'Chin-up' => ['lats', 'biceps', 'upper_back'],
        'Dip' => ['chest', 'triceps', 'shoulders'],
        // Chest and shoulders
        'Bench Press' => ['chest', 'triceps', 'shoulders'],
        'Incline Bench Press' => ['chest', 'shoulders', 'triceps'],
        'Incline Dumbbell Press' => ['chest', 'shoulders', 'triceps'],
        'Dumbbell Bench Press' => ['chest', 'triceps', 'shoulders'],
        'Chest Press Machine' => ['chest', 'triceps', 'shoulders'],
        'Cable Fly' => ['chest', 'shoulders'],
        'Pec Deck' => ['chest', 'shoulders'],
        'Overhead Press' => ['shoulders', 'triceps'],
        'Dumbbell Shoulder Press' => ['shoulders', 'triceps'],
        'Lateral Raise' => ['shoulders'],
        'Rear Delt Fly' => ['shoulders', 'upper_back'],
        'Face Pull' => ['shoulders', 'upper_back'],
        // Back
        'Lat Pulldown' => ['lats', 'upper_back', 'biceps'],
        'Single-arm Lat Pulldown' => ['lats', 'upper_back', 'biceps'],
        'Barbell Row' => ['upper_back', 'lats', 'biceps', 'lower_back'],
        'T-Bar Row' => ['upper_back', 'lats', 'biceps', 'lower_back'],
        'Seated Cable Row' => ['upper_back', 'lats', 'biceps'],
        'Dumbbell Row' => ['lats', 'upper_back', 'biceps'],
        'Deadlift' => ['glutes', 'hamstrings', 'lower_back', 'quads', 'upper_back', 'forearms'],
        'Shrug' => ['upper_back', 'forearms'],
        // Legs
        'Romanian Deadlift' => ['hamstrings', 'glutes', 'lower_back'],
        'Squat' => ['quads', 'glutes', 'lower_back'],
        'Hack Squat' => ['quads', 'glutes'],
        'Leg Press' => ['quads', 'glutes'],
        'Bulgarian Split Squat' => ['quads', 'glutes', 'hamstrings'],
        'Leg Extension' => ['quads'],
        'Leg Curl' => ['hamstrings'],
        'Hip Thrust' => ['glutes', 'hamstrings'],
        'Calf Raise' => ['calves'],
        // Arms
        'Barbell Curl' => ['biceps', 'forearms'],
        'Dumbbell Curl' => ['biceps', 'forearms'],
        'Hammer Curl' => ['biceps', 'forearms'],
        'Preacher Curl' => ['biceps', 'forearms'],
        'Triceps Pushdown' => ['triceps'],
        'Overhead Triceps Extension' => ['triceps'],
        'Skull Crusher' => ['triceps'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            // Empty for a person's own exercise until they choose one.
            $table->string('main_group', 20)->nullable();
            $table->json('helping_groups')->nullable();
        });

        foreach (self::GROUPS as $name => $groups) {
            DB::table('exercises')->whereNull('user_id')->where('name', $name)->update([
                'main_group' => $groups[0],
                'helping_groups' => json_encode(array_slice($groups, 1)),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn(['main_group', 'helping_groups']);
        });
    }
};
