<?php

namespace App\Services;

use App\Models\ChatLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AiService
{
    /** @var array<int, array{q: string, a: string}> */
    protected array $faq = [
        [
            'q' => 'ai roadmap generator workspace how to use',
            'a' => 'MirrorBridge runs a visual AI Roadmap Generator workspace with presets, preview, and export.',
        ],
        [
            'q' => 'ai roadmap generator install laravel filament',
            'a' => 'Clone the repo, composer install, copy .env, key:generate, migrate --seed, php artisan serve.',
        ],
        [
            'q' => 'ai roadmap generator admin overview metrics',
            'a' => 'Filament /admin shows tool runs, pipeline value, and open tickets.',
        ],
        [
            'q' => 'batch queue presets export analytics',
            'a' => 'Batch, presets, export, and analytics modules ship beside the primary workspace.',
        ],
        [
            'q' => 'minneapolis remote teams service area',
            'a' => 'We support Minneapolis operators and remote teams worldwide.',
        ],
        [
            'q' => 'ai roadmap generator pricing estimate',
            'a' => 'Demo pricing is seeded; adjust product prices in admin Inventory.',
        ],
        [
            'q' => 'whatsapp mirrorbridge support status',
            'a' => 'Message MirrorBridge on WhatsApp or call (612) 555-8742 for status.',
        ],
    ];

    public function chat(string $message, ?string $sessionId = null): array
    {
        $reply = null;
        $source = 'demo';

        if ($key = config('services.openai.key')) {
            try {
                $reply = $this->callOpenAi($message, $key);
                $source = 'openai';
            } catch (\Throwable) {
                $reply = null;
            }
        }

        if (! $reply && ($gemini = config('services.gemini.key'))) {
            try {
                $reply = $this->callGemini($message, $gemini);
                $source = 'gemini';
            } catch (\Throwable) {
                $reply = null;
            }
        }

        if (! $reply) {
            $reply = $this->demoReply($message);
            $source = 'demo';
        }

        ChatLog::query()->create([
            'session_id' => $sessionId,
            'message' => $message,
            'reply' => $reply,
            'source' => $source,
        ]);

        return ['reply' => $reply, 'source' => $source];
    }

    public function generate(string $type, string $prompt): string
    {
        $message = match ($type) {
            'blog' => "Write a concise blog post outline and intro for a ai roadmap generator about: {$prompt}",
            'description' => "Write a compelling product description for ai roadmap generator: {$prompt}",
            'automation' => "Suggest 5 practical AI automations for a ai roadmap generator SaaS related to: {$prompt}",
            'troubleshoot' => "Troubleshoot this ai roadmap generator operations issue with clear steps: {$prompt}",
            default => $prompt,
        };

        $result = $this->chat($message);

        return $result['reply'];
    }

    protected function demoReply(string $message): string
    {
        $hay = Str::lower($message);
        $best = null;
        $bestScore = 0;

        foreach ($this->faq as $item) {
            $score = 0;
            foreach (explode(' ', $item['q']) as $word) {
                if ($word !== '' && str_contains($hay, $word)) {
                    $score++;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $item['a'];
            }
        }

        if ($best && $bestScore > 0) {
            return $best;
        }

        return 'Thanks for reaching MirrorBridge Ai. We build AI Roadmap Generator workspaces with admin overview. Ask about install steps — or call (612) 555-8742.';
    }

    protected function callOpenAi(string $message, string $key): string
    {
        $response = Http::withToken($key)
            ->timeout(30)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => config('services.openai.model', 'gpt-4o-mini'),
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are the MirrorBridge Ai assistant for a AI Roadmap Generator product. Be concise about workspace steps, install, and admin overview. Never invent legal, medical, or financial guarantees.',
                    ],
                    ['role' => 'user', 'content' => $message],
                ],
                'temperature' => 0.4,
            ]);

        $response->throw();

        return (string) data_get($response->json(), 'choices.0.message.content', 'Unable to generate a response.');
    }

    protected function callGemini(string $message, string $key): string
    {
        $model = config('services.gemini.model', 'gemini-1.5-flash');
        $response = Http::timeout(30)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$key}", [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => "You are the MirrorBridge Ai assistant for a AI Roadmap Generator product. Be concise about workspace steps, install, and admin overview. Never invent legal, medical, or financial guarantees.
{$message}"],
                        ],
                    ],
                ],
            ]);

        $response->throw();

        return (string) data_get($response->json(), 'candidates.0.content.parts.0.text', 'Unable to generate a response.');
    }
}
