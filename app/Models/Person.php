<?php

namespace App\Models;

use App\EncryptedAttribute;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'family_id',
    'parent_id',
    'name',
    'gender',
    'status',
    'born_date',
    'died_date',
    'spouse_name',
    'notes',
    'created_by',
])]
class Person extends Model
{
    /** @use HasFactory<PersonFactory> */
    use HasFactory;

    protected $table = 'persons';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'family_id' => 'integer',
            'parent_id' => 'integer',
            'created_by' => 'integer',
            'name' => EncryptedAttribute::class,
            'gender' => 'string',
            'status' => 'boolean',
            'born_date' => EncryptedAttribute::class,
            'died_date' => EncryptedAttribute::class,
            'spouse_name' => EncryptedAttribute::class,
            'notes' => EncryptedAttribute::class,
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
