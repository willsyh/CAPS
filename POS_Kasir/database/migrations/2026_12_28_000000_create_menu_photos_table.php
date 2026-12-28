<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Uploaded menu photos for hosts without a persistent disk (Vercel).
     *
     * Contents are base64 because the schema builder has no portable
     * MEDIUMBLOB, and a plain BLOB stops at 64 KB.
     */
    public function up(): void
    {
        Schema::create('menu_photos', function (Blueprint $table) {
            $table->string('path', 100)->primary();
            $table->string('mime', 50);
            $table->mediumText('contents');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_photos');
    }
};
