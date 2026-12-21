<?php

use App\Http\Controllers\Api\AgentRunController;
use App\Http\Controllers\Api\ArtifactController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CharacterController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\PromptTemplateController;
use App\Http\Controllers\Api\ProviderController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\SceneController;
use App\Http\Controllers\Api\WorkspaceController;
use App\Http\Controllers\Api\WorkspaceSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::middleware('throttle:auth')->prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/prompt-templates', [PromptTemplateController::class, 'index']);
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    Route::get('/workspaces', [WorkspaceController::class, 'index']);
    Route::post('/workspaces', [WorkspaceController::class, 'store']);
    Route::get('/workspaces/{workspaceId}', [WorkspaceController::class, 'show'])
        ->whereUuid('workspaceId');
    Route::patch('/workspaces/{workspaceId}', [WorkspaceController::class, 'update'])
        ->whereUuid('workspaceId');

    Route::get('/workspaces/{workspaceId}/settings', [WorkspaceSettingsController::class, 'show'])
        ->whereUuid('workspaceId');
    Route::patch('/workspaces/{workspaceId}/settings', [WorkspaceSettingsController::class, 'update'])
        ->whereUuid('workspaceId');

    Route::get('/workspaces/{workspaceId}/providers', [ProviderController::class, 'index'])
        ->whereUuid('workspaceId');
    Route::post('/workspaces/{workspaceId}/providers', [ProviderController::class, 'store'])
        ->whereUuid('workspaceId');
    Route::patch('/providers/{providerId}', [ProviderController::class, 'update'])
        ->whereUuid('providerId');
    Route::post('/providers/{providerId}/test', [ProviderController::class, 'test'])
        ->whereUuid('providerId');

    Route::get('/workspaces/{workspaceId}/projects', [ProjectController::class, 'index'])
        ->whereUuid('workspaceId');
    Route::post('/workspaces/{workspaceId}/projects', [ProjectController::class, 'store'])
        ->whereUuid('workspaceId');
    Route::get('/projects/{projectId}', [ProjectController::class, 'show'])
        ->whereUuid('projectId');
    Route::patch('/projects/{projectId}', [ProjectController::class, 'update'])
        ->whereUuid('projectId');
    Route::delete('/projects/{projectId}', [ProjectController::class, 'destroy'])
        ->whereUuid('projectId');

    Route::get('/projects/{projectId}/conversations', [ConversationController::class, 'index'])
        ->whereUuid('projectId');
    Route::post('/projects/{projectId}/conversations', [ConversationController::class, 'store'])
        ->whereUuid('projectId');
    Route::get('/conversations/{conversationId}', [ConversationController::class, 'show'])
        ->whereUuid('conversationId');
    Route::get('/conversations/{conversationId}/messages', [MessageController::class, 'index'])
        ->whereUuid('conversationId');
    Route::post('/conversations/{conversationId}/messages', [MessageController::class, 'store'])
        ->whereUuid('conversationId');

    Route::middleware('throttle:generation')->group(function () {
        Route::post('/projects/{projectId}/generate/{stage}', [AgentRunController::class, 'generate'])
            ->whereUuid('projectId');
        Route::post('/jobs/{jobId}/retry', [AgentRunController::class, 'retry'])
            ->whereUuid('jobId');
        Route::post('/projects/{projectId}/reviews', [ReviewController::class, 'store'])
            ->whereUuid('projectId');
    });

    Route::get('/projects/{projectId}/jobs', [AgentRunController::class, 'index'])
        ->whereUuid('projectId');
    Route::get('/jobs/{jobId}', [AgentRunController::class, 'show'])
        ->whereUuid('jobId');
    Route::post('/jobs/{jobId}/cancel', [AgentRunController::class, 'cancel'])
        ->whereUuid('jobId');
    Route::get('/jobs/{jobId}/events', [AgentRunController::class, 'events'])
        ->whereUuid('jobId');

    Route::get('/projects/{projectId}/reviews', [ReviewController::class, 'index'])
        ->whereUuid('projectId');
    Route::get('/reviews/{reviewId}', [ReviewController::class, 'show'])
        ->whereUuid('reviewId');

    Route::get('/projects/{projectId}/characters', [CharacterController::class, 'index'])
        ->whereUuid('projectId');
    Route::post('/projects/{projectId}/characters', [CharacterController::class, 'store'])
        ->whereUuid('projectId');
    Route::get('/characters/{characterId}', [CharacterController::class, 'show'])
        ->whereUuid('characterId');
    Route::put('/characters/{characterId}', [CharacterController::class, 'update'])
        ->whereUuid('characterId');
    Route::get('/characters/{characterId}/versions', [CharacterController::class, 'versions'])
        ->whereUuid('characterId');
    Route::post('/characters/{characterId}/versions', [CharacterController::class, 'storeVersion'])
        ->whereUuid('characterId');
    Route::get('/character-versions/{versionId}', [CharacterController::class, 'showVersion'])
        ->whereUuid('versionId');
    Route::put('/character-versions/{versionId}', [CharacterController::class, 'updateVersion'])
        ->whereUuid('versionId');
    Route::post('/character-versions/{versionId}/approve', [CharacterController::class, 'approveVersion'])
        ->whereUuid('versionId');

    Route::get('/scenes/{sceneId}', [SceneController::class, 'show'])
        ->whereUuid('sceneId');
    Route::put('/scenes/{sceneId}', [SceneController::class, 'update'])
        ->whereUuid('sceneId');

    Route::middleware('throttle:exports')->group(function () {
        Route::post('/projects/{projectId}/exports', [ExportController::class, 'store'])
            ->whereUuid('projectId');
    });
    Route::get('/exports/{exportId}', [ExportController::class, 'show'])
        ->whereUuid('exportId');
    Route::get('/exports/{exportJob}/download', [ExportController::class, 'download'])
        ->whereUuid('exportJob')
        ->middleware('signed')
        ->name('exports.download');

    Route::get('/projects/{projectId}/{resource}', [ArtifactController::class, 'index'])
        ->whereUuid('projectId')
        ->where('resource', 'briefs|stories|scripts|storyboards|prompts|documents');
    Route::post('/projects/{projectId}/{resource}', [ArtifactController::class, 'store'])
        ->whereUuid('projectId')
        ->where('resource', 'briefs|stories|scripts|storyboards|prompts|documents');
    Route::get('/{resource}/{id}', [ArtifactController::class, 'show'])
        ->where('resource', 'briefs|stories|scripts|storyboards|prompts|documents')
        ->whereUuid('id');
    Route::put('/{resource}/{id}', [ArtifactController::class, 'update'])
        ->where('resource', 'briefs|stories|scripts|storyboards|prompts|documents')
        ->whereUuid('id');
    Route::post('/{resource}/{id}/approve', [ArtifactController::class, 'approve'])
        ->where('resource', 'briefs|stories|scripts|storyboards|prompts|documents')
        ->whereUuid('id');
});
