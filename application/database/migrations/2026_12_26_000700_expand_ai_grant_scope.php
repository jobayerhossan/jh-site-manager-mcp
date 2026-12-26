<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_grants', function (Blueprint $t) {
            $t->dropForeign(['workspace_id', 'website_id']);
        });
        Schema::table('ai_grants', function (Blueprint $t) {
            $t->unsignedBigInteger('website_id')->nullable()->change();
            $t->string('site_scope', 16)->default('single');
            $t->json('selected_website_ids')->nullable();
        });
        Schema::table('ai_grants', function (Blueprint $t) {
            $t->foreign(['workspace_id', 'website_id'])->references(['workspace_id', 'id'])->on('websites')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('ai_grants')->where('site_scope', '!=', 'single')->orWhereNull('website_id')->exists()) {
            throw new RuntimeException('Revoke and remove non-single grants before rolling back scope schema.');
        }
        Schema::table('ai_grants', fn (Blueprint $t) => $t->dropForeign(['workspace_id', 'website_id']));
        Schema::table('ai_grants', function (Blueprint $t) {
            $t->unsignedBigInteger('website_id')->nullable(false)->change();
            $t->dropColumn(['site_scope', 'selected_website_ids']);
        });
        Schema::table('ai_grants', fn (Blueprint $t) => $t->foreign(['workspace_id', 'website_id'])->references(['workspace_id', 'id'])->on('websites')->cascadeOnDelete());
    }
};
