<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompensationRequest extends Model
{
    protected $fillable = ['employee_id', 'requested_for', 'requested_minutes', 'kind', 'status', 'reason', 'created_by', 'decided_by', 'completed_by', 'completed_at'];
    protected function casts(): array { return ['requested_for' => 'date', 'completed_at' => 'datetime']; }
    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
}
