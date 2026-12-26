<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_grants', function (Blueprint $t) {
            $t->string('resource', 512)->nullable();
        });
        Schema::create('mcp_token_resources', function (Blueprint $t) {
            $t->string('token_id', 100)->primary();
            $t->foreignId('ai_grant_id')->constrained()->cascadeOnDelete();
            $t->string('resource', 512);
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_token_resources');
        Schema::table('ai_grants', fn (Blueprint $t) => $t->dropColumn('resource'));
    }
};
