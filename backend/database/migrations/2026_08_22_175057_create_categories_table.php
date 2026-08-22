<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('nepali_title')->nullable();
            $table->text('description')->nullable();

            // "Latest" is a view over every article rather than a bucket articles
            // are filed into. It is a real, routable section with its own copy, so
            // it lives here — but nothing may be assigned to it.
            $table->boolean('is_virtual')->default(false);

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_virtual', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
