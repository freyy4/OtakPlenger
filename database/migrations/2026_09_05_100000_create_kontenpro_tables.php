<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('workspace_user', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role');
            $t->unique(['workspace_id', 'user_id']);
        });
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('code');
            $t->string('city')->nullable();
            $t->string('contact_name')->nullable();
            $t->string('contact_phone')->nullable();
            $t->string('instagram')->nullable();
            $t->string('tiktok')->nullable();
            $t->decimal('monthly_budget', 18, 2)->nullable();
            $t->string('status');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['workspace_id', 'status']);
            $t->unique(['workspace_id', 'code']);
        });
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->string('platform');
            $t->dateTime('scheduled_at')->nullable();
            $t->string('pillar');
            $t->text('caption')->nullable();
            $t->text('hashtags')->nullable();
            $t->string('creator')->nullable();
            $t->string('asset_url')->nullable();
            $t->string('format');
            $t->string('status');
            $t->string('published_url')->nullable();
            $t->string('external_id')->nullable();
            $t->string('asset_path')->nullable();
            $t->string('sync_error')->nullable();
            $t->dateTime('synced_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['workspace_id', 'status']);
            $t->index(['workspace_id', 'branch_id']);
            $t->index(['workspace_id', 'scheduled_at']);
        });
        Schema::create('ideas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->string('platform');
            $t->string('pillar');
            $t->text('hook')->nullable();
            $t->text('concept')->nullable();
            $t->text('cta')->nullable();
            $t->string('creator')->nullable();
            $t->string('status');
            $t->foreignId('converted_post_id')->nullable()->constrained('posts')->restrictOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['workspace_id', 'status']);
            $t->index(['workspace_id', 'branch_id']);
        });
        Schema::create('boosters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->string('platform');
            $t->foreignId('post_id')->nullable()->constrained()->restrictOnDelete();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->decimal('budget', 18, 2);
            $t->string('objective');
            $t->string('status');
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('views')->nullable();
            $t->unsignedBigInteger('clicks')->nullable();
            $t->unsignedBigInteger('likes')->nullable();
            $t->unsignedBigInteger('comments')->nullable();
            $t->unsignedBigInteger('shares')->nullable();
            $t->unsignedBigInteger('saves')->nullable();
            $t->unsignedBigInteger('baseline_engagement')->nullable();
            $t->decimal('actual_spend', 18, 2)->nullable();
            $t->decimal('revenue', 18, 2)->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['workspace_id', 'status']);
            $t->index(['workspace_id', 'branch_id']);
            $t->index(['workspace_id', 'starts_at']);
        });
        Schema::create('lives', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->string('platform');
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->string('host');
            $t->string('co_host')->nullable();
            $t->text('products')->nullable();
            $t->decimal('target_gmv', 18, 2)->nullable();
            $t->unsignedBigInteger('target_viewers')->nullable();
            $t->decimal('actual_gmv', 18, 2)->nullable();
            $t->unsignedBigInteger('peak_viewers')->nullable();
            $t->text('notes')->nullable();
            $t->string('status');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['workspace_id', 'status']);
            $t->index(['workspace_id', 'branch_id']);
            $t->index(['workspace_id', 'starts_at']);
        });

        Schema::create('branch_user', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unique(['branch_id', 'user_id']);
        });
        Schema::create('idea_votes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('idea_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unique(['idea_id', 'user_id']);
        });
        Schema::create('metric_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->restrictOnDelete();
            $t->string('source');
            $t->dateTime('recorded_at');
            foreach (['views', 'likes', 'comments', 'shares', 'saves', 'clicks'] as $metric) {
                $t->unsignedBigInteger($metric)->nullable();
            } $t->timestamps();
            $t->index(['post_id', 'recorded_at']);
        });
        Schema::create('social_connections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->string('platform');
            $t->string('external_user_id');
            $t->text('access_token');
            $t->text('refresh_token')->nullable();
            $t->dateTime('expires_at');
            $t->string('last_error')->nullable();
            $t->dateTime('synced_at')->nullable();
            $t->timestamps();
            $t->unique(['branch_id', 'platform']);
        });
    }

    public function down(): void
    {
        foreach (['social_connections', 'metric_snapshots', 'idea_votes', 'branch_user', 'lives', 'boosters', 'ideas', 'posts', 'branches', 'workspace_user', 'workspaces'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
