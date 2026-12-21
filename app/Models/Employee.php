<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Employee extends Model
{
    protected $fillable = ['name', 'registration', 'email', 'department', 'department_id', 'job_title', 'admission_date', 'active'];
    protected function casts(): array { return ['admission_date' => 'date', 'active' => 'boolean']; }
    public function departmentRelation(): BelongsTo { return $this->belongsTo(Department::class, 'department_id'); }
    public function workSessions(): HasMany { return $this->hasMany(WorkSession::class); }
    public function user(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(User::class); }
    public function transactions(): HasMany { return $this->hasMany(BankTransaction::class); }
    public function compensationRequests(): HasMany { return $this->hasMany(CompensationRequest::class); }
    public function getBalanceMinutesAttribute(): int { return (int) $this->transactions()->sum('signed_minutes'); }

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        if ($user->role === 'admin') return $query;
        if ($user->role !== 'manager' || ! $user->company_id) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('departmentRelation', function (Builder $department) use ($user) {
            $department->where('company_id', $user->company_id);
        });
    }

    public function isAccessibleTo(User $user): bool
    {
        if ($user->role === 'admin') return true;
        if ($user->role === 'employee') return (int) $this->id === (int) $user->employee_id;
        if ($user->role !== 'manager' || ! $user->company_id) return false;
        $department = $this->relationLoaded('departmentRelation')
            ? $this->departmentRelation
            : $this->departmentRelation()->with('company')->first();

        return (int) $department?->company_id === (int) $user->company_id;
    }
}
