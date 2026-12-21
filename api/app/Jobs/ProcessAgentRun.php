<?php

namespace App\Jobs;

use App\Models\AgentRun;
use App\Models\AiProviderConfig;
use App\Models\CreativeBrief;
use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class ProcessAgentRun implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 1;

    public function __construct(public string $agentRunId) {}

    public function uniqueId(): string
    {
        return $this->agentRunId;
    }

    public function handle(): void
    {
        $run = AgentRun::query()->find($this->agentRunId);
        if ($run === null || in_array($run->status, ['completed', 'failed', 'cancelled'], true)) {
            return;
        }

        $run->update(['status' => 'running', 'started_at' => $run->started_at ?? now(), 'error_code' => null, 'error_detail' => null]);

        try {
            $provider = AiProviderConfig::query()
                ->where('workspace_id', $run->workspace_id)
                ->where('is_enabled', true)
                ->orderByDesc('is_default')
                ->orderBy('created_at')
                ->first();

            if ($provider === null) {
                throw new \RuntimeException('No enabled AI provider is configured for this workspace. Add and enable a provider in workspace settings.');
            }

            $model = $provider->config_json['model'] ?? null;
            if (! is_string($model) || trim($model) === '') {
                throw new \RuntimeException('The configured AI provider is missing a model name.');
            }

            $idea = (string) data_get($run->input_json, 'input.idea', '');
            if (trim($idea) === '') {
                throw new \RuntimeException('The submitted idea is empty.');
            }

            $messages = [['role' => 'system', 'content' => $this->systemPrompt($run->stage)]];
            if ($run->conversation_id !== null) {
                foreach (Message::query()->where('conversation_id', $run->conversation_id)->orderBy('created_at')->get() as $message) {
                    $messages[] = ['role' => $message->role === 'assistant' ? 'assistant' : 'user', 'content' => $message->content_md];
                }
            } else {
                $messages[] = ['role' => 'user', 'content' => $idea];
            }

            $baseUrl = rtrim((string) ($provider->config_json['base_url'] ?? 'https://api.openai.com/v1'), '/');
            $secret = $provider->encrypted_secret ? Crypt::decryptString($provider->encrypted_secret) : null;
            $request = Http::acceptJson()->timeout(90)->connectTimeout(10);
            if ($secret !== null && $secret !== '') {
                $request = $request->withToken($secret);
            }

            $response = $request->post($baseUrl.'/chat/completions', [
                'model' => $model,
                'temperature' => (float) ($provider->config_json['temperature'] ?? 0.7),
                'messages' => $messages,
                'response_format' => ['type' => 'json_object'],
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException('The AI provider returned HTTP '.$response->status().'. Check the provider URL, model, and credentials.');
            }

            $answer = $response->json('choices.0.message.content');
            if (! is_string($answer) || trim($answer) === '') {
                throw new \RuntimeException('The AI provider returned an empty response.');
            }

            $json = json_decode($answer, true);
            if (! is_array($json)) {
                $json = ['title' => 'Creative brief', 'idea' => $idea, 'response' => $answer];
            }
            $title = trim((string) ($json['title'] ?? 'Creative brief')) ?: 'Creative brief';
            $content = $this->formatBrief($json);

            DB::transaction(function () use ($run, $provider, $model, $title, $json, $content) {
                $version = ((int) CreativeBrief::query()->where('project_id', $run->project_id)->lockForUpdate()->max('version')) + 1;
                $brief = CreativeBrief::create([
                    'workspace_id' => $run->workspace_id,
                    'project_id' => $run->project_id,
                    'version' => $version,
                    'status' => 'draft',
                    'content_json' => array_merge($json, ['title' => $title]),
                    'content_md' => $content,
                    'source_run_id' => $run->id,
                ]);

                if ($run->conversation_id !== null) {
                    Message::create([
                        'workspace_id' => $run->workspace_id,
                        'conversation_id' => $run->conversation_id,
                        'project_id' => $run->project_id,
                        'role' => 'assistant',
                        'content_md' => $content,
                        'content_json' => $json,
                        'model_profile' => ['provider' => $provider->provider, 'model' => $model],
                        'meta_json' => ['artifact_type' => 'brief', 'artifact_id' => $brief->id],
                        'created_at' => now(),
                    ]);
                    $run->conversation()->update(['last_message_at' => now()]);
                }

                $run->update([
                    'status' => 'completed',
                    'output_artifact_type' => 'brief',
                    'output_artifact_id' => $brief->id,
                    'output_json' => $json,
                    'model_profile_json' => ['provider' => $provider->provider, 'model' => $model],
                    'finished_at' => now(),
                ]);
            });
        } catch (ConnectionException) {
            $this->failRun($run, 'provider_connection_failed', 'Could not connect to the configured AI provider. Check that it is reachable from the backend.');
        } catch (Throwable $error) {
            report($error);
            $this->failRun($run, 'generation_failed', $error->getMessage());
        }
    }

    private function failRun(AgentRun $run, string $code, string $message): void
    {
        $run->update(['status' => 'failed_recoverable', 'error_code' => $code, 'error_detail' => mb_substr($message, 0, 1000), 'finished_at' => now()]);
    }

    private function systemPrompt(string $stage): string
    {
        return 'You are StoryCraft, a thoughtful creative writing partner. Respond to the user naturally and help develop their idea. Create a useful structured creative brief that fits their request. Return only a JSON object with title, logline, synopsis, genre, themes, characters (array), and plot_beats (array). Do not invent claims about the user or their project. Current workflow stage: '.$stage.'.';
    }

    private function formatBrief(array $brief): string
    {
        $lines = ['# '.($brief['title'] ?? 'Creative brief')];
        foreach (['logline' => 'Logline', 'synopsis' => 'Synopsis', 'genre' => 'Genre', 'themes' => 'Themes', 'characters' => 'Characters', 'plot_beats' => 'Plot beats', 'response' => 'Creative response'] as $key => $label) {
            if (! array_key_exists($key, $brief) || $brief[$key] === null || $brief[$key] === '') {
                continue;
            }
            $value = $brief[$key];
            $lines[] = "\n## {$label}";
            $lines[] = is_array($value) ? implode("\n", array_map(fn ($item) => '- '.(is_scalar($item) ? $item : json_encode($item)), $value)) : (string) $value;
        }

        return implode("\n", $lines);
    }
}
