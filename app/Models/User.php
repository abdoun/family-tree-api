<?php

namespace App\Models;

use App\DataEncrypter;
use App\EncryptedAttribute;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

#[Fillable(['name', 'email', 'password', 'role', 'family_id', 'is_active'])]
#[Hidden(['password'])]
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Keep the login lookup hash in sync with the encrypted email.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty('email')) {
                $user->email_hash = app(DataEncrypter::class)->hash((string) $user->email);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => EncryptedAttribute::class,
            'email' => EncryptedAttribute::class,
            'password' => 'hashed',
            'family_id' => 'integer',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * The family this admin belongs to (editor/reader admins).
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * The families this admin owns (super admins).
     */
    public function ownedFamilies(): HasMany
    {
        return $this->hasMany(Family::class, 'owner_id');
    }

    public function createdPersons(): HasMany
    {
        return $this->hasMany(Person::class, 'created_by');
    }

    public function isSuper(): bool
    {
        return $this->role === 'super';
    }

    public function isReader(): bool
    {
        return $this->role === 'reader';
    }

    /**
     * The families the given user is allowed to access.
     *
     * Super admins own families; editor/reader admins belong to exactly one family.
     * An unassigned admin has no access to any family.
     *
     * @return array<int, int>
     */
    public function allowedFamilyIds(): array
    {
        if ($this->isSuper()) {
            return $this->ownedFamilies()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        }

        if (in_array($this->role, ['editor', 'reader'], true) && $this->family_id !== null) {
            return [(int) $this->family_id];
        }

        return [];
    }

    public function canAccessFamily(Family|int|null $family): bool
    {
        if ($family === null) {
            return false;
        }

        $familyId = $family instanceof Family ? (int) $family->id : $family;

        return in_array($familyId, $this->allowedFamilyIds(), true);
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }
}
