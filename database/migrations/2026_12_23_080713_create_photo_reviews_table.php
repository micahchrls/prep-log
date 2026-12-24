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
        Schema::create('photo_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('result');
            $table->timestamps();
        });

        Schema::create('photo_review_photo', function (Blueprint $table) {
            $table->foreignId('photo_review_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('progress_photo_id')->constrained()->cascadeOnDelete();

            $table->primary(['photo_review_id', 'progress_photo_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('photo_review_photo');
        Schema::dropIfExists('photo_reviews');
    }
};
