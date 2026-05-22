<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sentiment_histories', function (Blueprint $table) {
            $table->id();
            $table->text('text');
            $table->enum('sentiment', ['positive', 'negative', 'neutral', 'mixed']);
            $table->unsignedTinyInteger('confidence')->default(0);
            $table->json('emotions')->nullable();
            $table->text('summary')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sentiment_histories');
    }
};
