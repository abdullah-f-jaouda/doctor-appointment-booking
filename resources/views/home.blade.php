@extends('layouts.app')
@section('title',__('الرئيسية'))
@section('content')
<section class="hero">
  <div class="hero-copy">
    <div class="eyebrow hero-eyebrow"><span class="eyebrow-dot"></span>{{ __('رعايتك الصحية تبدأ من هنا') }}</div>
    <h1><span class="welcome-greeting">{{ __('مرحباً،') }}</span><bdi class="welcome-name">{{ $user->name }}</bdi></h1>
    <p>{{ __('احجز موعدك مع الطبيب المناسب، وتابع تفاصيل زيارتك من مكان واحد.') }}</p>
    <div class="actions hero-actions">
      @if($user->role==='patient')
        <a class="primary hero-primary" href="{{ route('patient.doctors') }}">{{ __('ابحث عن طبيب') }} <span class="arrow">{{ app()->getLocale()==='ar'?'←':'→' }}</span></a>
        <a class="button hero-secondary" href="{{ route('patient.appointments') }}">{{ __('مواعيدي') }}</a>
      @elseif($user->role==='doctor')
        <a class="primary hero-primary" href="{{ route('doctor.appointments') }}">{{ __('عرض طلبات المواعيد') }}</a>
        <a class="button hero-secondary" href="{{ route('doctor.schedule') }}">{{ __('إدارة جدول العمل') }}</a>
      @else
        <a class="primary hero-primary" href="{{ route('admin.dashboard') }}">{{ __('فتح لوحة الإدارة') }}</a>
      @endif
    </div>
    <div class="hero-note"><span class="shield">✓</span>{{ __('خدمة آمنة') }} <span class="note-divider"></span>{{ __('مواعيد مرنة') }}</div>
  </div>
  <div class="hero-art" aria-hidden="true">
    <div class="art-ring ring-one"></div><div class="art-ring ring-two"></div>
    <img class="hero-mark" src="{{ asset('images/nabd-mark.svg') }}" alt="">
    <div class="hero-badge"><span class="badge-pulse">✦</span><span><b>{{ __('مواعيدك أسهل') }}</b><small>{{ __('احجز في الوقت الذي يناسبك') }}</small></span></div>
    <span class="art-spark spark-one">✦</span><span class="art-spark spark-two">+</span>
  </div>
</section>
@if($user->role==='patient')
  <section class="stats">
    <article class="stat"><span>{{ __('مواعيدك القادمة') }}</span><b>{{ $appointments->whereIn('status',['pending','confirmed'])->count() }}</b><small>{{ __('موعد في قائمة المتابعة') }}</small><span class="stat-icon">◷</span></article>
    <article class="stat light-stat"><span>{{ __('خدمة آمنة') }}</span><b>24/7</b><small>{{ __('احجز في الوقت الذي يناسبك') }}</small><span class="stat-icon">✚</span></article>
  </section>
@elseif($user->role==='doctor')
  <section class="stats"><article class="stat"><span>{{ __('طلبات تنتظر ردك') }}</span><b>{{ $pending }}</b><small>{{ __('راجع الطلبات وأكد المواعيد') }}</small><span class="stat-icon">◷</span></article></section>
@endif
<section class="section-head"><div><div class="eyebrow">{{ __('ابقَ على اطلاع') }}</div><h2>{{ __('آخر الإشعارات') }}</h2></div>@if($notifications->isNotEmpty())<form method="post" action="{{ route('notifications.read') }}">@csrf<button class="link">{{ __('وضع الكل كمقروء') }}</button></form>@endif</section>
<div class="notice-list">@forelse($notifications as $note)<article class="notice {{ $note->read_at?'read':'' }}"><span class="notice-icon">{{ $note->read_at?'✓':'•' }}</span><div><b>{{ __($note->message) }}</b><small>{{ $note->created_at->format('Y-m-d H:i') }}</small></div></article>@empty<div class="empty-notice"><span class="empty-bell">♧</span><div><b>{{ __('ستظهر إشعارات المواعيد هنا.') }}</b><small>{{ __('ابقَ على اطلاع') }}</small></div></div>@endforelse</div>
@if($user->role==='patient'&&$appointments->isNotEmpty())
  <section class="section-head recent-head"><div><div class="eyebrow">{{ __('المتابعة') }}</div><h2>{{ __('مواعيدك الأخيرة') }}</h2></div><a class="subtle-link" href="{{ route('patient.appointments') }}">{{ __('عرض الكل') }} {{ app()->getLocale()==='ar'?'←':'→' }}</a></section>
  @foreach($appointments as $appointment)<article class="card appt"><div><b>{{ __('د.') }} {{ $appointment->doctor->user->name }}</b><p>{{ $appointment->appointment_date->format('Y-m-d') }} · {{ substr($appointment->start_time,0,5) }}</p></div><span class="status status-{{ $appointment->status }}">{{ __(['pending'=>'بانتظار التأكيد','confirmed'=>'مؤكد','rejected'=>'مرفوض','cancelled'=>'ملغي','completed'=>'مكتمل'][$appointment->status]) }}</span></article>@endforeach
@endif
@endsection
