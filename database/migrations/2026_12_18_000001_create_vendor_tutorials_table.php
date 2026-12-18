<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Vendor Learning Center: admin-managed YouTube tutorials shown to approved vendors.
 *
 * Self-contained: no foreign keys and no reference to orders, payments, wallets or any other
 * existing table. Only metadata and the validated 11-character YouTube video ID are stored.
 * created_by / updated_by hold "guard:id" (e.g. "admin:3", "web:7"), the same convention the CMS
 * uses, because Admin and User ids live in different tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_tutorials', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description');
            $table->string('youtube_url', 255);
            $table->string('youtube_video_id', 11);
            $table->string('category', 60);
            $table->string('duration', 8)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 12)->default('draft');    // draft | published
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->string('created_by', 40)->nullable();
            $table->string('updated_by', 40)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('category');
            $table->index('display_order');
            $table->index('published_at');
            // Serves the vendor listing: published rows, featured first, then display order / recency.
            $table->index(['status', 'is_featured', 'display_order', 'published_at'], 'vendor_tutorials_listing_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_tutorials');
    }
};
