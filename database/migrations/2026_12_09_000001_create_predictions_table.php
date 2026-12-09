<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('source', 20)->default('upload');
            $table->string('engine', 40)->default('deepface-facenet');
            $table->string('original_file');
            $table->string('face_file')->nullable();
            $table->string('gradcam_file')->nullable();
            $table->string('lime_file')->nullable();
            $table->string('predicted_class', 32);
            $table->string('predicted_label', 64);
            $table->double('confidence')->default(0);
            $table->json('probabilities');
            $table->string('deepface_label', 64)->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->text('note')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index('predicted_class');
            $table->index('engine');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictions');
    }
};
