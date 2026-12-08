<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Doctor extends Model
{
    protected $fillable = ['user_id','specialty_id','bio','experience_years'];
    public function user() { return $this->belongsTo(User::class); }
    public function specialty() { return $this->belongsTo(Specialty::class); }
    public function schedules() { return $this->hasMany(Schedule::class); }
    public function leaves() { return $this->hasMany(DoctorLeave::class); }
    public function appointments() { return $this->hasMany(Appointment::class); }
}
