<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'phone_number',
    'photo',
    'class_id',
    'status',
    'symbol_number',
])]

#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_GRADUATED = 'graduated';

    public function isActive(): bool
    {
        return ($this->status ?? self::STATUS_ACTIVE) === self::STATUS_ACTIVE;
    }

    /**
     * Return the correct message when an account is blocked.
     */
    public function accountAccessMessage(): string
    {
        if (
            $this->role === 'student' &&
            $this->status === self::STATUS_GRADUATED
        ) {
            return 'Your student account has been marked as graduated. Login is no longer available.';
        }

        return "Your account is inactive, so you don't have access to LTU Academics.";
    }

    /** Role => dashboard route name. */
    public const ROLE_DASHBOARDS = [
        'admin'   => 'admin.dashboard',
        'teacher' => 'teacher.dashboard',
        'student' => 'student.dashboard',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    /** Route name of this user's dashboard. */
    public function dashboardRoute(): ?string
    {
        return self::ROLE_DASHBOARDS[$this->role] ?? null;
    }

    /**
     * Return the public URL of the saved profile photo.
     * Photos are stored in public/uploads/profile.
     */
    public function photoUrl(): ?string
    {
        if (! $this->photo) {
            return null;
        }

        $path = public_path('uploads/profile/' . $this->photo);

        return file_exists($path)
            ? asset('uploads/profile/' . $this->photo)
            : null;
    }

    /** Fallback avatar text. */
    public function initials(): string
    {
        $text = mb_strtoupper(mb_substr(trim((string) $this->name), 0, 2));

        return $text !== '' ? $text : 'U';
    }

    /** The class (faculty + semester) a student belongs to. */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public static function getEmailSingle($email)
    {
        return self::where('email', $email)->first();
    }

    public static function getAdmin()
    {
        return self::where('role', 'admin')->orderBy('id', 'desc');
    }
}
