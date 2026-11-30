<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HappibuddyReportRequest extends Model
{
    protected $table = "happibuddy_report_requests";

    protected $fillable = [
        'user_id',
        'psychologist_id',
        'requested_by_admin_id',
        'note',
        'report_id',
        'submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
    ];

    public function scopePending($query){
        return $query->whereNull('submitted_at');
    }

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function psychologist(){
        return $this->belongsTo(Psychologist::class);
    }

    public function requestedByAdmin(){
        return $this->belongsTo(Admin::class, 'requested_by_admin_id');
    }

    public function report(){
        return $this->belongsTo(HappibuddyMonthlyReport::class, 'report_id');
    }
}
