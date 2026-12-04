<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 32)->default('local');
            $table->string('storage_key', 190)->unique();
            $table->string('original_filename', 255)->nullable();
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('byte_size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->char('checksum_sha256', 64)->nullable()->index();
            $table->string('visibility', 16)->default('private')->index();
            $table->string('alt_text', 255)->nullable();
            $table->text('caption')->nullable();
            $table->string('attribution', 255)->nullable();
            $table->string('rights_source', 255)->nullable();
            $table->string('rights_status', 32)->default('pending')->index();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
