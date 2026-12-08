<header class="dashboard-header">
    <a class="dashboard-brand" href="{{ route('guide.dashboard') }}">@include('shared.brand-logo')<span> / Hướng dẫn viên</span></a>
    <nav aria-label="Điều hướng hướng dẫn viên">
        <a href="{{ route('guide.dashboard') }}" @if(request()->routeIs('guide.dashboard')) aria-current="page" @endif>Tổng quan</a>
        <a href="{{ route('guide.dashboard') }}#assignments">Lịch phân công</a>
        <a href="{{ route('guide.dashboard') }}#guide-actions">Việc cần xử lý</a>
        <a href="{{ route('guide.profile') }}" @if(request()->routeIs('guide.profile')) aria-current="page" @endif>Hồ sơ & bảo mật</a>
    </nav>
    <a href="{{ route('guide.logout') }}">Đăng xuất ↗</a>
</header>

@if(request()->attributes->get('guideAssignmentEvents', collect())->isNotEmpty())
<details class="guide-assignment-notices">
<summary style="cursor:pointer">Thông báo phân công · Các cập nhật gần nhất</summary>
@foreach(request()->attributes->get('guideAssignmentEvents') as $event)
<div style="padding:12px;border-bottom:1px solid #eee">
<strong>{{ $event->tour_title }} · Đoàn {{ $event->groupNumber }}</strong>
<p>{{ (int)$event->guide_id !== (int)session('guide_id') ? 'Đoàn đã được chuyển sang hướng dẫn viên khác.' : ($event->old_guide_id === null || (int)$event->old_guide_id !== (int)$event->guide_id ? 'Bạn được phân công phụ trách đoàn.' : 'Thông tin phân công của bạn đã được cập nhật.') }}</p>
@if($event->reason)<p>Lý do: {{ $event->reason }}</p>@endif
<small>{{ \Carbon\Carbon::parse($event->created_at)->format('d/m/Y H:i') }} · Người cập nhật: {{ $event->actor }}</small>
</div>
@endforeach
</details>
@endif
