<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Schedule extends Model
{
    protected $fillable = ['doctor_id','weekday','start_time','end_time','slot_duration','is_day_off'];
    protected $casts = ['is_day_off'=>'boolean'];
    public function doctor() { return $this->belongsTo(Doctor::class); }
}
