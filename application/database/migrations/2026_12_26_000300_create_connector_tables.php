<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wordpress_connections', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('website_id')->unique();
            $t->foreign(['workspace_id', 'website_id'])->references(['workspace_id', 'id'])->on('websites')->cascadeOnDelete();
            $t->string('approved_url', 512);
            $t->string('pair_hash', 64)->nullable()->unique();
            $t->timestamp('pair_expires_at')->nullable();
            $t->string('token_hash', 64)->nullable()->unique();
            $t->timestamp('token_expires_at')->nullable();
            $t->unsignedBigInteger('sequence')->default(0);
            $t->json('snapshot')->nullable();
            $t->timestamp('synced_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wordpress_connections');
    }
};
