<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiConfig extends Model
{
    public const PROVIDERS = ['groq', 'openrouter', 'openai', 'claude', 'gemini', 'deepseek'];

    public const PROVIDER_META = [
        'groq' => [
            'label' => 'Groq',
            'company' => 'Groq Inc.',
            'default_model' => 'llama-3.3-70b-versatile',
            'models' => [
                'llama-3.3-70b-versatile',
                'deepseek-r1-distill-llama-70b',
                'qwen-qwq-32b',
            ],
            'always_on' => false,
            'color' => '#f55036',
            'docs_url' => 'https://console.groq.com/docs',
        ],
        'openrouter' => [
            'label' => 'OpenRouter',
            'company' => 'OpenRouter',
            'default_model' => 'meta-llama/llama-3.3-70b-instruct:free',
            'models' => [
                'meta-llama/llama-3.3-70b-instruct:free',
                'deepseek/deepseek-chat-v3-0324:free',
                'qwen/qwen-2.5-72b-instruct:free',
            ],
            'always_on' => false,
            'color' => '#8b5cf6',
            'docs_url' => 'https://openrouter.ai/docs',
        ],
        'openai' => [
            'label' => 'OpenAI',
            'company' => 'OpenAI',
            'default_model' => 'gpt-4o-mini',
            'models' => ['gpt-4o-mini', 'gpt-4o', 'gpt-4-turbo', 'gpt-3.5-turbo'],
            'always_on' => false,
            'color' => '#10a37f',
            'docs_url' => 'https://platform.openai.com/docs',
        ],
        'claude' => [
            'label' => 'Claude',
            'company' => 'Anthropic',
            'default_model' => 'claude-sonnet-4-6',
            'models' => ['claude-sonnet-4-6', 'claude-opus-4-6', 'claude-haiku-4-5-20251001'],
            'always_on' => false,
            'color' => '#d97706',
            'docs_url' => 'https://docs.anthropic.com',
        ],
        'gemini' => [
            'label' => 'Gemini',
            'company' => 'Google',
            'default_model' => 'gemini-2.0-flash',
            'models' => ['gemini-2.0-flash', 'gemini-1.5-pro', 'gemini-1.5-flash'],
            'always_on' => false,
            'color' => '#4285f4',
            'docs_url' => 'https://ai.google.dev/docs',
        ],
        'deepseek' => [
            'label' => 'DeepSeek',
            'company' => 'DeepSeek AI',
            'default_model' => 'deepseek-chat',
            'models' => ['deepseek-chat', 'deepseek-reasoner'],
            'always_on' => false,
            'color' => '#0066ff',
            'docs_url' => 'https://platform.deepseek.com/api-docs',
        ],
    ];

    protected $fillable = [
        'user_id',
        'active_provider',
        'fallback_provider',
        'temperature',
        'max_tokens',
        'system_prompt',
        // Groq
        'groq_api_key', 'groq_model', 'groq_enabled',
        // OpenRouter
        'openrouter_api_key', 'openrouter_model', 'openrouter_enabled',
        // OpenAI
        'openai_api_key', 'openai_model', 'openai_enabled',
        // Claude
        'claude_api_key', 'claude_model', 'claude_enabled',
        // Gemini
        'gemini_api_key', 'gemini_model', 'gemini_enabled',
        // DeepSeek
        'deepseek_api_key', 'deepseek_model', 'deepseek_enabled',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'float',
            'max_tokens' => 'integer',
            'groq_enabled' => 'boolean',
            'openrouter_enabled' => 'boolean',
            'openai_enabled' => 'boolean',
            'claude_enabled' => 'boolean',
            'gemini_enabled' => 'boolean',
            'deepseek_enabled' => 'boolean',
        ];
    }

    // ── Per-admin config row ──────────────────────────────────────────────────
    public static function forUser(int $userId): self
    {
        return self::firstOrCreate(
            ['user_id' => $userId],
            [
                'active_provider' => 'groq',
                'temperature' => 0.3,
                'max_tokens' => 2000,
                'system_prompt' => '',
                'groq_model' => 'llama-3.3-70b-versatile',
                'openrouter_model' => 'meta-llama/llama-3.3-70b-instruct:free',
                'openai_model' => 'gpt-4o-mini',
                'claude_model' => 'claude-sonnet-4-6',
                'gemini_model' => 'gemini-2.0-flash',
                'deepseek_model' => 'deepseek-chat',
            ]
        )->fresh();
    }

    public static function current(): self
    {
        $userId = auth()->id();
        if ($userId) {
            return static::forUser($userId);
        }

        return static::first() ?? new static([
            'active_provider' => 'groq',
            'temperature' => 0.3,
            'max_tokens' => 2000,
            'system_prompt' => '',
            'groq_model' => 'llama-3.3-70b-versatile',
            'openrouter_model' => 'meta-llama/llama-3.3-70b-instruct:free',
            'openai_model' => 'gpt-4o-mini',
            'claude_model' => 'claude-sonnet-4-6',
            'gemini_model' => 'gemini-2.0-flash',
            'deepseek_model' => 'deepseek-chat',
        ]);
    }

    // ── Fallback ──────────────────────────────────────────────────────────────
    public function getFallbackProvider(): ?string
    {
        $fallback = $this->fallback_provider;
        if ($fallback === $this->active_provider) {
            return null;
        }

        return $fallback ?: null;
    }

    // ── Active provider info ──────────────────────────────────────────────────
    public function getActiveProvider(): string
    {
        return $this->active_provider ?? 'groq';
    }

    public function getActiveApiKey(): ?string
    {
        $slug = $this->getActiveProvider();

        return $this->{"{$slug}_api_key"} ?? null;
    }

    public function getActiveModel(): string
    {
        $slug = $this->getActiveProvider();

        return $this->{"{$slug}_model"} ?? self::PROVIDER_META[$slug]['default_model'];
    }

    // ── Set active provider ───────────────────────────────────────────────────
    public function setActiveProvider(string $slug): void
    {
        if (! in_array($slug, self::PROVIDERS, true)) {
            throw new \InvalidArgumentException("Unknown provider: {$slug}");
        }
        if (empty($this->{"{$slug}_api_key"})) {
            throw new \RuntimeException("Provider '{$slug}' has no API key. Set an API key first.");
        }
        $this->update(['active_provider' => $slug]);
    }

    // ── Update provider settings ──────────────────────────────────────────────
    public function updateProvider(string $slug, array $data): void
    {
        if (! in_array($slug, self::PROVIDERS, true)) {
            throw new \InvalidArgumentException("Unknown provider: {$slug}");
        }

        $updates = [];

        if (array_key_exists('api_key', $data) && $data['api_key'] !== null) {
            $updates["{$slug}_api_key"] = $data['api_key'];
        }
        if (array_key_exists('model', $data) && $data['model'] !== null) {
            $updates["{$slug}_model"] = $data['model'];
        }
        if (array_key_exists('enabled', $data)) {
            $updates["{$slug}_enabled"] = (bool) $data['enabled'];
            if (! $data['enabled'] && $this->active_provider === $slug) {
                $updates['active_provider'] = 'groq';
            }
        }

        if (! empty($updates)) {
            $this->update($updates);
        }
    }

    // ── Is provider ready ─────────────────────────────────────────────────────
    public function isProviderReady(string $slug): bool
    {
        return ($this->{"{$slug}_enabled"} ?? false)
            && ! empty($this->{"{$slug}_api_key"});
    }

    // ── Providers for view ────────────────────────────────────────────────────
    public function providersForView(): array
    {
        return collect(self::PROVIDERS)->map(function (string $slug) {
            $meta = self::PROVIDER_META[$slug];

            return [
                'slug' => $slug,
                'label' => $meta['label'],
                'company' => $meta['company'],
                'color' => $meta['color'],
                'docs_url' => $meta['docs_url'],
                'models' => $meta['models'],
                'always_on' => false,
                'model' => $this->{"{$slug}_model"} ?? $meta['default_model'],
                'has_key' => ! empty($this->{"{$slug}_api_key"}),
                'enabled' => (bool) ($this->{"{$slug}_enabled"} ?? false),
                'active' => $this->active_provider === $slug,
                'fallback' => $this->fallback_provider === $slug,
                'ready' => $this->isProviderReady($slug),
            ];
        })->all();
    }
}
