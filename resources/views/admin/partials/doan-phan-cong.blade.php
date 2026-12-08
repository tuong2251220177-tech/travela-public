<section class="assignment-directory x_panel" aria-labelledby="assignment-directory-title">
    <h2 id="assignment-directory-title">Danh sách đoàn</h2>
    <form method="get" action="{{ route('admin.guide-assignment') }}" class="assignment-filters">
        <div><label for="group-query">Tên tour</label><input class="form-control" id="group-query" name="q" maxlength="100" value="{{ is_string(request('q')) ? request('q') : '' }}"></div>
        <div><label for="group-guide">Hướng dẫn viên</label><select class="form-control" name="guide_id" id="group-guide"><option value="">Tất cả</option>@foreach($guides as $guide)<option value="{{ $guide->guide_id }}" @selected((string) request('guide_id') === (string) $guide->guide_id)>{{ $guide->full_name ?? $guide->name }}</option>@endforeach</select></div>
        <div><label for="group-date">Ngày khởi hành</label><input class="form-control" type="date" id="group-date" name="date" value="{{ is_string(request('date')) ? request('date') : '' }}"></div>
        <div><label for="group-state">Phân công</label><select class="form-control" id="group-state" name="assignment_state"><option value="">Tất cả</option><option value="assigned" @selected(request('assignment_state') === 'assigned')>Đã phân công</option><option value="unassigned" @selected(request('assignment_state') === 'unassigned')>Chưa phân công</option></select></div>
        <div class="assignment-filter-actions"><button class="btn btn-primary">Lọc</button><a href="{{ route('admin.guide-assignment') }}">Bỏ lọc</a></div>
    </form>
    <p class="assignment-result-count">{{ $groupPage->total() }} đoàn phù hợp · Phân công khác với trạng thái thực hiện chuyến đi.</p>
    <div class="assignment-group-list">
        @forelse($groupPage as $group)
            @php($groupAssignments = $assignmentsByGroup->get($group->id . ':' . $group->groupNumber, collect()))
            @php($currentAssignment = $groupAssignments->first())
            <article class="assignment-group">
                <div><h3>{{ $group->title }}</h3><p>{{ $group->destination }} · Đoàn {{ $group->groupNumber }}</p><p><strong>{{ $group->confirmed_guests }} khách xác nhận</strong> / {{ $group->minGuests }} khách tối thiểu</p><p>{{ $group->startDate ? \Carbon\Carbon::parse($group->startDate)->format('d/m/Y') : 'Chưa có ngày đi' }} → {{ $group->endDate ? \Carbon\Carbon::parse($group->endDate)->format('d/m/Y') : 'Chưa có ngày kết thúc' }}</p></div>
                <div class="assignment-group-action">
                    <span>{{ $currentAssignment ? $currentAssignment->guide_name : 'Chưa phân công' }}</span>
                    @if($groupAssignments->count() > 1)
                        <a href="{{ route('admin.trip-resolution') }}">Cần đối soát phân công trùng ↗</a>
                    @elseif($currentAssignment && in_array($currentAssignment->tour_status, ['completed', 'cancelled']))
                        <strong>{{ $currentAssignment->tour_status === 'completed' ? 'Đã hoàn thành' : 'Đã hủy' }}</strong>
                    @else
                        @if($currentAssignment)<small>{{ $currentAssignment->tour_status === 'in_progress' ? 'Đang diễn ra' : 'Đã phân công' }}</small>@endif
                        <button class="btn btn-primary" type="button" data-select-group="{{ $group->id }}:{{ $group->groupNumber }}" data-current-guide="{{ $currentAssignment->guide_id ?? '' }}">{{ $currentAssignment ? 'Xem phân công' : 'Phân công' }} →</button>
                    @endif
                </div>
            </article>
        @empty
            <p class="p-3">Không có đoàn phù hợp với bộ lọc.</p>
        @endforelse
    </div>
    <nav class="assignment-pagination" aria-label="Trang danh sách đoàn">
        @if($groupPage->previousPageUrl())<a href="{{ $groupPage->previousPageUrl() }}">← Trang trước</a>@endif
        <span>Trang {{ $groupPage->currentPage() }} / {{ $groupPage->lastPage() }}</span>
        @if($groupPage->nextPageUrl())<a href="{{ $groupPage->nextPageUrl() }}">Trang sau →</a>@endif
    </nav>
</section>
