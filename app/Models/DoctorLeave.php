<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DoctorLeave extends Model
{
    protected $fillable = ['doctor_id','leave_date','reason'];
    protected $casts = ['leave_date'=>'date'];
    public function doctor() { return $this->belongsTo(Doctor::class); }
}
