@extends('layouts.app')
@section('title',__('تسجيل الدخول'))
@section('content')<section class="auth card"><div class="eyebrow">{{ __('مرحباً بعودتك') }}</div><h1>{{ __('تسجيل الدخول') }}</h1><p class="muted">{{ __('ادخل إلى حسابك لمتابعة مواعيدك.') }}</p><form method="post" action="{{ route('login.store') }}">@csrf
<label>{{ __('البريد الإلكتروني') }}<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus></label>
<label>{{ __('كلمة المرور') }}<input type="password" name="password" autocomplete="current-password" required></label>
<label class="check"><input type="checkbox" name="remember" value="1"> {{ __('تذكرني') }}</label><button class="primary wide">{{ __('دخول إلى حسابي') }}</button></form>
<p class="center muted">{{ __('مريض جديد؟') }} <a href="{{ route('register') }}">{{ __('أنشئ حساباً مجانياً') }}</a></p></section>@endsection
