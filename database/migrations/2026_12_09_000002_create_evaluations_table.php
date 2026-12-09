<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('model', 100)->default('FER_DeepFace_Facenet');
            $table->double('accuracy')->default(0);
            $table->double('f1_macro')->default(0);
            $table->double('f1_weighted')->default(0);
            $table->json('classes');
            $table->json('confusion_matrix');
            $table->json('report')->nullable();
            $table->json('history')->nullable();
            $table->timestamp('trained_at')->nullable();
            $table->boolean('is_example')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};
