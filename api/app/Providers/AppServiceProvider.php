<?php

namespace App\Providers;

use App\Models\AgentRun;
use App\Models\AiProviderConfig;
use App\Models\AuditLog;
use App\Models\CanonFact;
use App\Models\Character;
use App\Models\CharacterVersion;
use App\Models\Conversation;
use App\Models\ConversationSummary;
use App\Models\CreativeBrief;
use App\Models\ExportJob;
use App\Models\GeneratedPrompt;
use App\Models\Message;
use App\Models\ProductionDocument;
use App\Models\Project;
use App\Models\PromptTemplate;
use App\Models\Scene;
use App\Models\ScriptVersion;
use App\Models\Shot;
use App\Models\Storyboard;
use App\Models\StoryVersion;
use App\Models\UsageRecord;
use App\Models\WorkflowCheckpoint;
use App\Models\Workspace;
use App\Policies\WorkspaceOwnedPolicy;
use App\Policies\WorkspacePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(Workspace::class, WorkspacePolicy::class);

        foreach ([
            Project::class,
            Conversation::class,
            Message::class,
            ConversationSummary::class,
            CanonFact::class,
            CreativeBrief::class,
            StoryVersion::class,
            ScriptVersion::class,
            Character::class,
            CharacterVersion::class,
            Storyboard::class,
            Scene::class,
            Shot::class,
            PromptTemplate::class,
            GeneratedPrompt::class,
            ProductionDocument::class,
            ExportJob::class,
            AgentRun::class,
            WorkflowCheckpoint::class,
            AiProviderConfig::class,
            UsageRecord::class,
            AuditLog::class,
        ] as $model) {
            Gate::policy($model, WorkspaceOwnedPolicy::class);
        }

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('generation', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?? $request->ip()));
        RateLimiter::for('exports', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?? $request->ip()));
    }
}
