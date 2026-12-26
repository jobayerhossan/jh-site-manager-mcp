<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_records', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('website_id');
            $t->foreign(['workspace_id', 'website_id'])->references(['workspace_id', 'id'])->on('websites')->cascadeOnDelete();
            $t->string('kind', 30);
            $t->string('title', 160);
            $t->text('notes')->nullable();
            $t->string('status', 30);
            $t->date('due_on')->nullable();
            $t->timestamp('reported_at')->nullable();
            $t->timestamps();
            $t->index(['workspace_id', 'kind', 'status']);
        });
        Schema::create('workspace_audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 80);
            $t->unsignedBigInteger('record_id')->nullable();
            $t->timestamp('created_at');
            $t->index(['workspace_id', 'created_at']);
        });
        Schema::create('maintenance_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->json('snapshot');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_reports');
        Schema::dropIfExists('workspace_audits');
        Schema::dropIfExists('maintenance_records');
    }
};
