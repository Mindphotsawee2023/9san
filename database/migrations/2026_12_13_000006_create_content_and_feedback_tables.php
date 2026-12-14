<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->json('intro')->nullable();
            $table->json('body')->nullable();
            $table->string('image_path')->nullable();
            $table->date('publish_date')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('legacy_id', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('photo_topics', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('legacy_id', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('photo_topic_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->json('title')->nullable();
            $table->json('caption')->nullable();
            $table->string('path');
            $table->boolean('is_cover')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->string('visit_status', 20)->nullable(); // visited | considering
            $table->string('topic', 20)->nullable(); // atmosphere | facilities | booking | website | other
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('message');
            $table->string('name', 100)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('page_visits', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_hash', 64);
            $table->date('visited_on');
            $table->timestamp('created_at')->nullable();
            $table->unique(['visitor_hash', 'visited_on']);
            $table->index('visited_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_visits');
        Schema::dropIfExists('feedback');
        Schema::dropIfExists('photos');
        Schema::dropIfExists('photo_topics');
        Schema::dropIfExists('stories');
    }
};
