<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Persisted, not derived. The public URL is stamped once when the
            // article is first published and never regenerated, so editing a
            // publish date afterwards cannot silently move a live URL.
            $table->string('slug')->nullable()->unique();

            $table->string('title');
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();

            // Byline as printed ("समाचार डेस्क"), independent of the account that typed it.
            $table->string('author')->nullable();

            $table->string('image_path')->nullable();
            $table->boolean('is_featured')->default(false);

            $table->string('status')->default('draft')->index();
            $table->timestamp('published_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // The public feed query: published, dated, newest first.
            $table->index(['status', 'published_at']);
            $table->index(['category_id', 'status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
