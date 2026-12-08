<?php
namespace App\Http\Controllers;
use App\Models\{Appointment,ClinicNotification,Doctor,Specialty};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PortalController extends Controller
{
    public function home(){
        $user=request()->user(); $notifications=$user->clinicNotifications()->latest()->take(6)->get();
        $appointments=$user->role==='patient' ? $user->appointments()->with('doctor.user','doctor.specialty')->latest('appointment_date')->take(6)->get() : collect();
        $pending=$user->role==='doctor' && $user->doctorProfile ? $user->doctorProfile->appointments()->where('status','pending')->count() : 0;
        return view('home',compact('user','notifications','appointments','pending'));
    }
    public function doctors(Request $request){
        $doctors=Doctor::with(['user','specialty'])->whereHas('user',fn($q)=>$q->where('is_active',true))
            ->when($request->q,fn($q,$v)=>$q->where(fn($w)=>$w->whereHas('user',fn($u)=>$u->where('name','like','%'.$v.'%'))->orWhereHas('specialty',fn($s)=>$s->where('name','like','%'.$v.'%'))))
            ->when($request->specialty,fn($q,$v)=>$q->where('specialty_id',$v))->orderBy('id')->get();
        $specialties=Specialty::orderBy('name')->get(); return view('patient.doctors',compact('doctors','specialties'));
    }
    public function slots(Request $request, \App\Services\AppointmentSlots $slots){
        $data=$request->validate(['doctor'=>'required|exists:doctors,id','date'=>'required|date_format:Y-m-d','ignore'=>'nullable|integer']);
        return response()->json($slots->forDay(Doctor::findOrFail($data['doctor']),$data['date'],$data['ignore']??null));
    }
    public function mine(){ $appointments=Appointment::with('doctor.user','doctor.specialty')->where('patient_id',request()->user()->id)->orderByDesc('appointment_date')->orderByDesc('start_time')->get(); return view('patient.appointments',compact('appointments')); }
    public function markNotifications(){ request()->user()->clinicNotifications()->whereNull('read_at')->update(['read_at'=>now()]); return back()->with('success','تم وضع الإشعارات كمقروءة.'); }
}
