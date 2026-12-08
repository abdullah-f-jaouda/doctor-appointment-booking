<?php

use App\Http\Controllers\{AdminController,AppointmentController,AuthController,PortalController};
use Illuminate\Support\Facades\Route;

Route::get('/',fn()=>auth()->check()?redirect()->route('home'):redirect()->route('login'));
Route::post('/language/{locale}',function(\Illuminate\Http\Request $request,string $locale){
    abort_unless(in_array($locale,['ar','en'],true),404);
    $request->session()->put('locale',$locale);
    return back();
})->name('language.switch');
Route::middleware('guest')->group(function(){
    Route::get('/login',[AuthController::class,'loginForm'])->name('login');
    Route::post('/login',[AuthController::class,'login'])->name('login.store');
    Route::get('/register',[AuthController::class,'registerForm'])->name('register');
    Route::post('/register',[AuthController::class,'register'])->name('register.store');
});
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function(){
    Route::get('/dashboard',[PortalController::class,'home'])->name('home');
    Route::post('/notifications/read',[PortalController::class,'markNotifications'])->name('notifications.read');
    Route::middleware('role:patient')->prefix('patient')->name('patient.')->group(function(){
        Route::get('/doctors',[PortalController::class,'doctors'])->name('doctors');
        Route::get('/slots',[PortalController::class,'slots'])->name('slots');
        Route::post('/appointments',[AppointmentController::class,'book'])->name('book');
        Route::get('/appointments',[PortalController::class,'mine'])->name('appointments');
        Route::put('/appointments/{appointment}',[AppointmentController::class,'reschedule'])->name('reschedule');
        Route::delete('/appointments/{appointment}',[AppointmentController::class,'cancel'])->name('cancel');
    });
    Route::middleware('role:doctor')->prefix('doctor')->name('doctor.')->group(function(){
        Route::get('/appointments',[AppointmentController::class,'doctorIndex'])->name('appointments');
        Route::patch('/appointments/{appointment}',[AppointmentController::class,'status'])->name('status');
        Route::post('/appointments/{appointment}/complete',[AppointmentController::class,'complete'])->name('complete');
        Route::get('/schedule',[AppointmentController::class,'schedule'])->name('schedule');
        Route::put('/schedule',[AppointmentController::class,'saveSchedule'])->name('schedule.save');
        Route::post('/leaves',[AppointmentController::class,'addLeave'])->name('leaves.add');
        Route::delete('/leaves/{leave}',[AppointmentController::class,'deleteLeave'])->name('leaves.delete');
    });
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function(){
        Route::get('/',[AdminController::class,'dashboard'])->name('dashboard');
        Route::post('/specialties',[AdminController::class,'specialty'])->name('specialties');
        Route::post('/doctors',[AdminController::class,'doctor'])->name('doctors');
        Route::put('/doctors/{user}',[AdminController::class,'updateDoctor'])->name('doctors.update');
        Route::patch('/patients/{user}',[AdminController::class,'togglePatient'])->name('patients.toggle');
    });
});
