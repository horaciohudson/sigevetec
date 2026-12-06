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
        Schema::create('portfolio_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('portfolio_items')
                ->restrictOnDelete();
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('portfolio_categories')
                ->nullOnDelete();
            $table->string('type', 20);
            $table->string('title', 160);
            $table->string('slug')->unique();
            $table->string('short_description', 300);
            $table->text('description');
            $table->json('technologies')->nullable();
            $table->json('features')->nullable();
            $table->string('status', 30)->default('planned');
            $table->string('demo_url')->nullable();
            $table->string('github_url')->nullable();
            $table->string('documentation_url')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['type', 'sort_order']);
            $table->index(['is_published', 'is_featured']);
            $table->index(['parent_id', 'sort_order']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portfolio_items');
    }
};
