<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\AdminDisplay;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'abilities', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_OWNER = 'owner';

    public const ROLE_STAFF = 'staff';

    /**
     * What staff may do, as agreed with the garden owner:
     * confirm bookings, read course requests and feedback, check payment slips.
     * Owners may do everything, including revenue, settings and backups.
     */
    public const STAFF_ABILITIES = [
        'bookings.confirm',
        'requests.read',
        'slips.verify',
    ];

    /**
     * Only garden staff have accounts, so any active account may open the panel.
     * Without this, Filament denies everyone once APP_ENV=production.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public const ABILITY_LABELS = [
        'bookings.confirm' => 'ยืนยันการจองพื้นที่',
        'requests.read' => 'อ่านคำขอสมัครเรียนและความคิดเห็น',
        'slips.verify' => 'ตรวจสลิปการโอนเงิน',
    ];

    public const ROLE_LABELS = [
        self::ROLE_OWNER => 'เจ้าของสวน (ทำได้ทุกอย่าง)',
        self::ROLE_STAFF => 'พนักงาน',
    ];

    /** Passwords too easy to guess: the starter one and its usual cousins. */
    public const WEAK_PASSWORDS = ['1234', '12345', '123456', '12345678', 'password', 'admin', 'admin1234'];

    public function hasAbility(string $ability): bool
    {
        return $this->isOwner() || in_array($ability, $this->staffAbilities(), true);
    }

    /** @return list<string> */
    public function staffAbilities(): array
    {
        // Staff set up before per-person abilities keep every staff ability.
        return array_values(array_intersect($this->abilities ?? self::STAFF_ABILITIES, self::STAFF_ABILITIES));
    }

    public function hasWeakPassword(): bool
    {
        foreach (self::WEAK_PASSWORDS as $guess) {
            if (Hash::check($guess, $this->password)) {
                return true;
            }
        }

        return false;
    }

    /** Owners who can still log in; the last one must never be locked out or demoted. */
    public static function activeOwnerCount(): int
    {
        return static::where('role', self::ROLE_OWNER)->where('is_active', true)->count();
    }

    public function isLastActiveOwner(): bool
    {
        return $this->isOwner() && $this->is_active && self::activeOwnerCount() <= 1;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'abilities' => 'array',
            'ui_preferences' => 'array',
        ];
    }

    /** How this person wants the admin panel to look; missing choices use the easy-to-read defaults. */
    public function displayPreferences(): array
    {
        return AdminDisplay::resolve($this->ui_preferences ?? []);
    }
}
