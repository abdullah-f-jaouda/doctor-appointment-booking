<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicNotification extends Model
{
    protected $fillable = ['user_id','appointment_id','type','message','read_at'];
    protected $casts = ['read_at'=>'datetime'];
    public function user() { return $this->belongsTo(User::class); }
    public function appointment() { return $this->belongsTo(Appointment::class); }
}
