<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('contact_name', 160)->nullable();
            $table->string('email', 254)->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['workspace_id', 'id']);
            $table->index(['workspace_id', 'status']);
        });

        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->string('name', 160);
            $table->string('url', 512);
            $table->string('platform', 30)->default('other');
            $table->string('status', 20)->default('active');
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->unique(['workspace_id', 'url']);
            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'client_id']);
            $table->foreign(['workspace_id', 'client_id'])->references(['workspace_id', 'id'])->on('clients')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('websites');
        Schema::dropIfExists('clients');
    }
};
