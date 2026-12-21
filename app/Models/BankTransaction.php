<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankTransaction extends Model
{
    protected $fillable = ['employee_id', 'work_session_id', 'compensation_request_id', 'type', 'minutes', 'signed_minutes', 'description', 'created_by'];
    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function workSession(): BelongsTo { return $this->belongsTo(WorkSession::class); }
    public function compensationRequest(): BelongsTo { return $this->belongsTo(CompensationRequest::class); }
}
