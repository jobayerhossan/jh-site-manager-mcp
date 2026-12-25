<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->unique(['workspace_id', 'id'], 'websites_workspace_id_unique');
        });
        Schema::create('website_monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('website_id')->unique();
            $table->boolean('enabled')->default(false);
            $table->string('approved_url', 512);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('next_check_at')->nullable();
            $table->string('lease_token', 64)->nullable();
            $table->timestamp('lease_until')->nullable();
            $table->timestamps();
            $table->index(['enabled', 'next_check_at', 'lease_until']);
            $table->foreign(['workspace_id', 'website_id'])->references(['workspace_id', 'id'])->on('websites')->cascadeOnDelete();
        });
        Schema::create('website_checks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('website_id');
            $table->string('target_url', 512);
            $table->timestamp('checked_at');
            $table->string('outcome', 20);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('response_ms')->nullable();
            $table->timestamp('tls_expires_at')->nullable();
            $table->string('reason', 60)->nullable();
            $table->index(['workspace_id', 'website_id', 'checked_at']);
            $table->index('checked_at');
            $table->foreign(['workspace_id', 'website_id'])->references(['workspace_id', 'id'])->on('websites')->cascadeOnDelete();
        });
        Schema::create('website_incidents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('website_id');
            $table->string('target_url', 512);
            $table->timestamp('started_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->string('closure_reason', 60)->nullable();
            $table->string('reason', 60)->nullable();
            $table->index(['workspace_id', 'website_id', 'closed_at']);
            $table->foreign(['workspace_id', 'website_id'])->references(['workspace_id', 'id'])->on('websites')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_incidents');
        Schema::dropIfExists('website_checks');
        Schema::dropIfExists('website_monitors');
        Schema::table('websites', fn (Blueprint $table) => $table->dropUnique('websites_workspace_id_unique'));
    }
};
