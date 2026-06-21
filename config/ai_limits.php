<?php

/*
|--------------------------------------------------------------------------
| AI Provider Free-Tier Limits (reference values)
|--------------------------------------------------------------------------
|
| Used by the AI Usage page to show "how much is left today" per provider.
| These are the published free-tier limits and DO drift — adjust them here
| if a provider changes its quotas or you upgrade a key to a paid tier.
|
|   tpd = tokens per day      rpd = requests per day
|   tpm = tokens per minute   rpm = requests per minute
|
| Set a value to null when the provider does not publish / enforce it.
| Usage shown on the page is what THIS app recorded today (server time);
| the real provider window may reset on a different schedule.
|
*/

return [
    'groq' => [
        'label' => 'Groq',
        'default_model' => 'llama-3.3-70b-versatile',
        'tpd' => 100000,
        'rpd' => 1000,
        'tpm' => 12000,
        'rpm' => 30,
    ],
    'gemini' => [
        'label' => 'Gemini',
        'default_model' => 'gemini-2.5-flash',
        'tpd' => null,
        'rpd' => 200,
        'tpm' => 1000000,
        'rpm' => 15,
    ],
    'openrouter' => [
        'label' => 'OpenRouter',
        'default_model' => null,
        'tpd' => null,
        'rpd' => 50,
        'tpm' => null,
        'rpm' => 20,
    ],
    'openai' => [
        'label' => 'OpenAI',
        'default_model' => null,
        'tpd' => null,
        'rpd' => null,
        'tpm' => null,
        'rpm' => null,
    ],
    'claude' => [
        'label' => 'Claude',
        'default_model' => null,
        'tpd' => null,
        'rpd' => null,
        'tpm' => null,
        'rpm' => null,
    ],
    'deepseek' => [
        'label' => 'DeepSeek',
        'default_model' => null,
        'tpd' => null,
        'rpd' => null,
        'tpm' => null,
        'rpm' => null,
    ],
];
