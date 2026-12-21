<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const TEMPLATES = [
        ['story-first-spark', 'Story', 'Turn a starting idea into a warm, structured story brief.'],
        ['short-form-video', 'Script', 'Shape a concise script with a clear hook, beats, and ending.'],
        ['character-world', 'Character', 'Develop a character with a distinct voice, motivation, and arc.'],
        ['scene-storyboard', 'Storyboard', 'Break a story into visual scenes with practical shot direction.'],
        ['image-prompt-pack', 'Prompts', 'Create consistent image prompts for characters and settings.'],
        ['social-content', 'Social', 'Adapt a story idea into platform-ready social content.'],
    ];

    public function up(): void
    {
        foreach (self::TEMPLATES as [$key, $agent, $body]) {
            DB::table('prompt_templates')->updateOrInsert(
                ['key' => $key, 'version' => 1],
                [
                    'id' => (string) Str::uuid(),
                    'agent' => $agent,
                    'locale' => 'en',
                    'body_md' => $body,
                    'schema_version' => 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        }
    }

    public function down(): void
    {
        DB::table('prompt_templates')->whereIn('key', array_column(self::TEMPLATES, 0))->delete();
    }
};
