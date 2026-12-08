<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
class AuthController extends Controller
{
    public function loginForm(){ return view('auth.login'); }
    public function registerForm(){ return view('auth.register'); }
    public function register(Request $request){
        $data=$request->validate(['name'=>'required|string|max:100','email'=>'required|email|max:150|unique:users','phone'=>'nullable|string|max:25','password'=>['required','confirmed',Password::min(8)]]);
        $user=User::create($data+['role'=>'patient','is_active'=>true]); Auth::login($user); $request->session()->regenerate(); return redirect()->route('home');
    }
    public function login(Request $request){
        $credentials=$request->validate(['email'=>'required|email','password'=>'required|string']); $credentials['is_active']=true;
        if(!Auth::attempt($credentials,$request->boolean('remember'))) return back()->withErrors(['email'=>'بيانات الدخول غير صحيحة أو الحساب موقوف.'])->onlyInput('email');
        $request->session()->regenerate(); return redirect()->intended(route('home'));
    }
    public function logout(Request $request){ Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect()->route('login'); }
}
