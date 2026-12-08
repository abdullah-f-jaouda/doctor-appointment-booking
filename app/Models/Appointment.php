<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Appointment extends Model
{
    protected $fillable = ['patient_id','doctor_id','appointment_date','start_time','end_time','status','reason','active_flag'];
    protected $casts = ['appointment_date'=>'date'];
    public function patient() { return $this->belongsTo(User::class,'patient_id'); }
    public function doctor() { return $this->belongsTo(Doctor::class); }
}
