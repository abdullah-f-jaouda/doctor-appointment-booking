<?php
namespace App\Services;
use App\Models\Doctor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
class AppointmentSlots
{
    public function forDay(Doctor $doctor, string $date, ?int $ignoreAppointment = null): array
    {
        try { $day = Carbon::createFromFormat('Y-m-d', $date)->startOfDay(); }
        catch (\Throwable) { return []; }
        if (!$day || $day->toDateString() !== $date || $day->isBefore(today()) || $doctor->leaves()->whereDate('leave_date',$date)->exists()) return [];
        $schedule = $doctor->schedules()->where('weekday',$day->dayOfWeek)->where('is_day_off',false)->first();
        if (!$schedule) return [];
        $taken = $doctor->appointments()->whereDate('appointment_date',$date)->where('active_flag',true)
            ->when($ignoreAppointment, fn($q) => $q->where('id','<>',$ignoreAppointment))->pluck('start_time')->map(fn($t)=>substr((string)$t,0,5))->all();
        $result=[]; $start=Carbon::parse($date.' '.$schedule->start_time); $end=Carbon::parse($date.' '.$schedule->end_time);
        $step=max(10,min(180,(int)$schedule->slot_duration));
        while($start->copy()->addMinutes($step)->lte($end)) {
            $time=$start->format('H:i'); if(!in_array($time,$taken,true) && (!$day->isToday() || $start->isFuture())) $result[]=$time;
            $start->addMinutes($step);
        }
        return $result;
    }
}
