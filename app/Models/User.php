<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'shop_name',
        'phone',
        'address',
        'is_active',
        'subscription_ends_at',
        'active_branch_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'subscription_ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isWorkshop(): bool
    {
        return $this->role === 'workshop';
    }

    public function hasActiveSubscription(): bool
    {
        return $this->subscription_ends_at && $this->subscription_ends_at->isFuture();
    }

    /** Whole calendar days (Cairo time) until the subscription ends; negative once it has ended. */
    public function subscriptionDaysLeft(): ?int
    {
        if (!$this->subscription_ends_at) {
            return null;
        }

        $today = now('Africa/Cairo')->startOfDay();
        $end = $this->subscription_ends_at->copy()->timezone('Africa/Cairo')->startOfDay();

        return (int) round($today->diffInDays($end, false));
    }

    /** Days-before-expiry reminder stages, largest first. */
    public const SUBSCRIPTION_REMINDER_DAYS = [10, 5, 1];

    /**
     * The reminder due right now (10, 5 or 1 day(s) before expiry), or null.
     * Returns ['stage' => 10|5|1, 'days' => int, 'tone' => ..., 'title' => ..., 'message' => ...].
     */
    public function subscriptionReminder(): ?array
    {
        $days = $this->subscriptionDaysLeft();
        if (!$this->isWorkshop() || $days === null || $days < 0 || $days > self::SUBSCRIPTION_REMINDER_DAYS[0]) {
            return null;
        }

        $stage = collect(self::SUBSCRIPTION_REMINDER_DAYS)->last(fn ($d) => $days <= $d);
        $when = match (true) {
            $days === 0 => 'النهارده',
            $days === 1 => 'بكرة',
            $days === 2 => 'بعد يومين',
            $days <= 10 => 'بعد ' . $days . ' أيام',
        };

        return [
            'stage' => $stage,
            'days' => $days,
            'tone' => $stage === 10 ? 'info' : ($stage === 5 ? 'warning' : 'danger'),
            'title' => $stage === 1 ? 'اشتراكك قرب يخلص!' : 'تذكير بتجديد الاشتراك',
            'message' => 'اشتراكك هينتهي ' . $when . ' (' . $this->subscription_ends_at->format('Y-m-d') . '). جدد دلوقتي عشان الشغل ما يقفش.',
        ];
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function activeBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'active_branch_id');
    }
}
