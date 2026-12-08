<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Specialty;
use App\Models\Doctor;
use App\Models\Schedule;
use Illuminate\Support\Facades\Hash;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $heart=Specialty::firstOrCreate(['name'=>'طب القلب'],['description'=>'تشخيص وعلاج أمراض القلب']);
        Specialty::firstOrCreate(['name'=>'طب الأطفال'],['description'=>'رعاية الأطفال واليافعين']);
        Specialty::firstOrCreate(['name'=>'طب الأسرة'],['description'=>'الرعاية الصحية العامة']);
        $admin=User::firstOrCreate(['email'=>'admin@clinic.test'],['name'=>'مدير النظام','password'=>Hash::make('Clinic123!'),'role'=>'admin','phone'=>'0910000000','is_active'=>true]);
        $doctorUser=User::firstOrCreate(['email'=>'doctor@clinic.test'],['name'=>'د. ليلى منصور','password'=>Hash::make('Clinic123!'),'role'=>'doctor','phone'=>'0910000001','is_active'=>true]);
        $doctor=Doctor::firstOrCreate(['user_id'=>$doctorUser->id],['specialty_id'=>$heart->id,'bio'=>'استشارية أمراض القلب، تهتم بالوقاية والرعاية المتكاملة.','experience_years'=>12]);
        $patient=User::firstOrCreate(['email'=>'patient@clinic.test'],['name'=>'مريم أحمد','password'=>Hash::make('Clinic123!'),'role'=>'patient','phone'=>'0910000002','is_active'=>true]);
        foreach(range(0,6) as $weekday) Schedule::firstOrCreate(['doctor_id'=>$doctor->id,'weekday'=>$weekday],['start_time'=>'09:00','end_time'=>'14:00','slot_duration'=>30,'is_day_off'=>$weekday>=5]);
    }
}
