<?php
namespace App\Http\Controllers;
use App\Models\{Appointment,ClinicNotification,Doctor,DoctorLeave,Schedule};
use App\Services\AppointmentSlots;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AppointmentController extends Controller
{
    private function notice(int $user,int $appointment,string $type,string $message): void { ClinicNotification::create(['user_id'=>$user,'appointment_id'=>$appointment,'type'=>$type,'message'=>$message]); }
    public function book(Request $request,AppointmentSlots $slots){
        $data=$request->validate(['doctor_id'=>'required|exists:doctors,id','appointment_date'=>'required|date_format:Y-m-d|after_or_equal:today','start_time'=>'required|date_format:H:i','reason'=>'nullable|string|max:1000']);
        $doctor=Doctor::with('user')->findOrFail($data['doctor_id']); abort_unless($doctor->user->is_active,404);
        if(!in_array($data['start_time'],$slots->forDay($doctor,$data['appointment_date']),true)) return back()->withErrors(['start_time'=>'الفترة المحددة لم تعد متاحة.'])->withInput();
        try { DB::transaction(function()use($data,$doctor,$request){$schedule=$doctor->schedules()->where('weekday',\Carbon\Carbon::parse($data['appointment_date'])->dayOfWeek)->firstOrFail();$end=\Carbon\Carbon::parse($data['appointment_date'].' '.$data['start_time'])->addMinutes($schedule->slot_duration)->format('H:i:s');$appointment=Appointment::create(['patient_id'=>$request->user()->id,'doctor_id'=>$doctor->id,'appointment_date'=>$data['appointment_date'],'start_time'=>$data['start_time'],'end_time'=>$end,'reason'=>$data['reason']??null]);$this->notice($request->user()->id,$appointment->id,'booked','تم استلام طلب حجزك.');$this->notice($doctor->user_id,$appointment->id,'booked','لديك طلب موعد جديد.');}); }
        catch(QueryException){return back()->withErrors(['start_time'=>'سبق حجز هذه الفترة. اختر موعداً آخر.']);}
        return redirect()->route('patient.appointments')->with('success','تم إرسال طلب الحجز للطبيب.');
    }
    public function reschedule(Request $request,Appointment $appointment,AppointmentSlots $slots){
        abort_unless($appointment->patient_id===$request->user()->id && in_array($appointment->status,['pending','confirmed'],true) && ($appointment->appointment_date->isToday()||$appointment->appointment_date->isFuture()),403);
        $data=$request->validate(['appointment_date'=>'required|date_format:Y-m-d|after_or_equal:today','start_time'=>'required|date_format:H:i']);
        if(!in_array($data['start_time'],$slots->forDay($appointment->doctor,$data['appointment_date'],$appointment->id),true))return back()->withErrors(['start_time'=>'الفترة المحددة لم تعد متاحة.']);
        try{DB::transaction(function()use($appointment,$data,$request){$minutes=(int)$appointment->doctor->schedules()->where('weekday',\Carbon\Carbon::parse($data['appointment_date'])->dayOfWeek)->value('slot_duration');$appointment->update(['appointment_date'=>$data['appointment_date'],'start_time'=>$data['start_time'],'end_time'=>\Carbon\Carbon::parse($data['appointment_date'].' '.$data['start_time'])->addMinutes($minutes)->format('H:i:s'),'status'=>'pending']);$this->notice($request->user()->id,$appointment->id,'rescheduled','تم إرسال طلب تغيير الموعد للطبيب.');$this->notice($appointment->doctor->user_id,$appointment->id,'rescheduled','طلب المريض تغيير موعده.');});}
        catch(QueryException){return back()->withErrors(['start_time'=>'الفترة المحددة لم تعد متاحة.']);}
        return back()->with('success','أرسلنا طلب التغيير للطبيب للتأكيد.');
    }
    public function cancel(Request $request,Appointment $appointment){
        abort_unless($appointment->patient_id===$request->user()->id && in_array($appointment->status,['pending','confirmed'],true) && ($appointment->appointment_date->isToday()||$appointment->appointment_date->isFuture()),403);
        $appointment->update(['status'=>'cancelled','active_flag'=>null]);$this->notice($appointment->doctor->user_id,$appointment->id,'cancelled','ألغى المريض الموعد.');return back()->with('success','تم إلغاء الموعد.');
    }
    public function doctorIndex(Request $request){$doctor=$request->user()->doctorProfile;$items=$doctor->appointments()->with('patient')->when($request->status,fn($q,$v)=>$q->where('status',$v))->when($request->date,fn($q,$v)=>$q->whereDate('appointment_date',$v))->orderBy('appointment_date')->orderBy('start_time')->get();return view('doctor.appointments',compact('items'));}
    public function status(Request $request,Appointment $appointment){abort_unless($appointment->doctor_id===$request->user()->doctorProfile->id&&$appointment->status==='pending',403);$data=$request->validate(['status'=>'required|in:confirmed,rejected']);$appointment->update(['status'=>$data['status'],'active_flag'=>$data['status']==='rejected'?null:true]);$this->notice($appointment->patient_id,$appointment->id,$data['status'],$data['status']==='confirmed'?'أكد الطبيب موعدك.':'اعتذر الطبيب عن الموعد.');return back()->with('success','تم تحديث حالة الطلب.');}
    public function complete(Request $request,Appointment $appointment){abort_unless($appointment->doctor_id===$request->user()->doctorProfile->id&&$appointment->status==='confirmed',403);$appointment->update(['status'=>'completed','active_flag'=>null]);return back()->with('success','تم تسجيل الموعد كمكتمل.');}
    public function schedule(Request $request){$schedules=$request->user()->doctorProfile->schedules()->orderBy('weekday')->get()->keyBy('weekday');$leaves=$request->user()->doctorProfile->leaves()->whereDate('leave_date','>=',today())->orderBy('leave_date')->get();return view('doctor.schedule',compact('schedules','leaves'));}
    public function saveSchedule(Request $request){$doctor=$request->user()->doctorProfile;$data=$request->validate(['days'=>'required|array','days.*.off'=>'nullable|boolean','days.*.start'=>'required|date_format:H:i','days.*.end'=>'required|date_format:H:i','days.*.duration'=>'required|integer|between:10,180']);foreach($data['days'] as $weekday=>$day){if(empty($day['off'])&&$day['start']>=$day['end'])return back()->withErrors(['days'=>'وقت نهاية الدوام يجب أن يلي وقت البداية.']);$conflict=$doctor->appointments()->whereIn('status',['pending','confirmed'])->whereRaw('DAYOFWEEK(appointment_date) = ?',[(int)$weekday+1])->where(function($q)use($day){$q->whereTime('start_time','<',$day['start'])->orWhereTime('end_time','>',$day['end']);})->exists();if($conflict)return back()->withErrors(['days'=>'هناك مواعيد قائمة خارج أوقات العمل الجديدة أو في يوم إجازة.']);Schedule::updateOrCreate(['doctor_id'=>$doctor->id,'weekday'=>$weekday],['start_time'=>$day['start'],'end_time'=>$day['end'],'slot_duration'=>$day['duration'],'is_day_off'=>(bool)($day['off']??false)]);}return back()->with('success','تم حفظ جدول العمل.');}
    public function addLeave(Request $request){$data=$request->validate(['leave_date'=>'required|date|after_or_equal:today','reason'=>'nullable|string|max:255']);$doctor=$request->user()->doctorProfile;if($doctor->appointments()->whereDate('appointment_date',$data['leave_date'])->whereIn('status',['pending','confirmed'])->exists())return back()->withErrors(['leave_date'=>'يوجد موعد قائم في هذا اليوم. عالجه قبل تسجيل الإجازة.']);$doctor->leaves()->create($data);return back()->with('success','تم تسجيل الإجازة.');}
    public function deleteLeave(Request $request,DoctorLeave $leave){abort_unless($leave->doctor_id===$request->user()->doctorProfile->id,403);$leave->delete();return back()->with('success','تم حذف الإجازة.');}
}
