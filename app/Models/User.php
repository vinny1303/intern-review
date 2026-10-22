<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'department_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
        ];
    }

    /**
     * Die Abteilung, zu der der Benutzer gehört.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Die Abteilung, die der Benutzer leitet (falls er Abteilungsleiter ist).
     *
     * @return HasOne<Department, $this>
     */
    public function ledDepartment(): HasOne
    {
        return $this->hasOne(Department::class, 'head_id');
    }

    /**
     * Die Praktikanten, die der Benutzer betreut.
     *
     * @return HasMany<Intern, $this>
     */
    public function mentoredInterns(): HasMany
    {
        return $this->hasMany(Intern::class, 'mentor_id');
    }

    /**
     * Leitet der Benutzer eine Abteilung?
     */
    public function isDepartmentHead(): bool
    {
        return $this->ledDepartment()->exists();
    }
}
