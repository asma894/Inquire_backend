<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'interval',
        'price',
        'is_trial_eligible',
        'features',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_trial_eligible' => 'boolean',
        'is_active' => 'boolean',
        'features' => 'array',
        'sort_order' => 'integer',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function getIntervalLabelAttribute(): string
    {
        return match ($this->interval) {
            'month' => 'Monthly',
            'year' => 'Yearly',
            default => ucfirst($this->interval),
        };
    }

    public function getPriceLabelAttribute(): string
    {
        return $this->price == 0 ? 'Free' : '$'.number_format($this->price, 2);
    }

    public function getBadgeClassAttribute(): string
    {
        return match (strtolower($this->slug)) {
            'simple' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
            'pro' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
            default => 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400',
        };
    }

    /**
     * Seed-ready default plans. Call from a seeder.
     */
    public static function defaults(): array
    {
        return [
            [
                'name' => 'Simple',
                'slug' => 'simple',
                'interval' => 'month',
                'price' => 0.00,
                'is_trial_eligible' => true,
                'features' => [
                    '3 datasets',
                    '50 AI queries / month',
                    'Basic chart types',
                    'CSV & PDF export',
                    'Email support',
                ],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'interval' => 'month',
                'price' => 19.99,
                'is_trial_eligible' => true,
                'features' => [
                    'Unlimited datasets',
                    'Unlimited AI queries',
                    'All chart types',
                    'Priority support',
                    'Audit logs',
                    'Advanced analytics',
                ],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'interval' => 'month',
                'price' => 49.99,
                'is_trial_eligible' => false,
                'features' => [
                    'Everything in Pro',
                    'Up to 10 team members',
                    'Custom integrations',
                    'Dedicated SLA & support',
                    'White-label reports',
                    'API access',
                ],
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];
    }
}
