<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, HasUuids;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department_id',
        'job_title',
        'hire_date',
        'salary',
        'phone',
        'address',
        'medical_allowance',
        'normal_allowance',
        'is_supervisor',
        'archived_at',
        'must_change_password',
        'face_enrolled_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'salary' => 'decimal:2',
            'hire_date' => 'date',
            'archived_at' => 'datetime',
            'is_supervisor' => 'boolean',
            'face_enrolled_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    // User belongs to a department
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    // User may be the head of multiple departments
    public function headedDepartments(): HasMany
    {
        return $this->hasMany(Department::class, 'head_id')
            ->whereNull('archived_at');
    }

    public function warnings(): HasMany
    {
        return $this->hasMany(Warning::class);
    }

    public function strikes(): HasMany
    {
        return $this->hasMany(Strike::class);
    }

    // The token's "sub" claim = the user's UUID
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    // Extra claims inside the token
    public function getJWTCustomClaims()
    {
        return ['role' => $this->role];
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function appraisalsAsEmployee(): HasMany { return $this->hasMany(Appraisal::class, 'employee_id'); }
    public function appraisalsAsReviewer(): HasMany { return $this->hasMany(Appraisal::class, 'reviewer_id'); }
    public function salaryChanges(): HasMany { return $this->hasMany(SalaryChange::class); }

    public function isHrOrAbove(): bool
    {
        return in_array($this->role, ['hr', 'admin'], true);
    }

    // Used by WarningController and StrikeController
    public function canManage(User $target): bool
    {
        if ($this->id === $target->id) {
            return false;
        }

        return match ($this->role) {
            'admin' => $target->role !== 'admin',
            'hr' => $this->is_supervisor || $target->role === 'employee',
            default => false,
        };
    }

    public function ledProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'lead_id')
            ->whereNull('archived_at');
    }
}
