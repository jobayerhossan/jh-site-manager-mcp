<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_grants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('website_id');
            $t->foreign(['workspace_id', 'website_id'])->references(['workspace_id', 'id'])->on('websites')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name', 100);
            $t->string('token_hash', 64)->nullable()->unique();
            $t->uuid('oauth_client_id')->nullable()->unique();
            $t->boolean('can_write')->default(false);
            $t->timestamp('expires_at');
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });
        Schema::create('ai_approvals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ai_grant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('maintenance_record_id')->constrained()->cascadeOnDelete();
            $t->foreignId('approved_by')->constrained('users')->cascadeOnDelete();
            $t->string('operation', 40);
            $t->string('arguments_hash', 64);
            $t->timestamp('expires_at');
            $t->timestamp('consumed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_approvals');
        Schema::dropIfExists('ai_grants');
    }
};
