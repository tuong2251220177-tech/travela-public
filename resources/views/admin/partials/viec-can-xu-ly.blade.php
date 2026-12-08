<style>
.admin-worklist{padding:24px;margin:0 0 24px;background:#fff;border:1px solid #e5def3;border-radius:18px}.admin-worklist h2{font-size:21px;margin:0 0 8px;color:#29213e}.admin-worklist>p{color:#7b7087;font-size:13px}.worklist-tabs{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:20px 0}.worklist-tabs a{padding:16px;border:1px solid #e8e0f3;border-radius:12px;color:#64556f;background:#faf8ff;font-size:13px}.worklist-tabs strong{display:block;font-size:27px;color:#7040cf;margin-bottom:4px}.worklist-tabs a[aria-current=page]{background:#efe7ff;border-color:#8d62dd}.worklist-table{overflow:auto}.worklist-table table{width:100%;min-width:630px}.worklist-table th{font-size:12px;background:#f8f5fc;padding:12px}.worklist-table td{padding:14px 12px;border-bottom:1px solid #eee8f5;font-size:13px;vertical-align:middle}.worklist-table td small{display:block;color:#82748e;margin-top:4px}.worklist-table a{color:#6941df;font-weight:600}.worklist-empty{text-align:center;padding:28px;color:#81728e;background:#faf8ff;border-radius:12px}.worklist-pages{display:flex;justify-content:space-between;margin-top:18px;gap:12px}.admin-worklist a:focus-visible{outline:3px solid #ad8de7;outline-offset:3px}@media(max-width:900px){.worklist-tabs{grid-template-columns:repeat(2,minmax(0,1fr))}.admin-worklist{padding:16px}}
</style>
<section class="admin-worklist" id="viec-can-xu-ly" aria-labelledby="worklist-title">
    <h2 id="worklist-title">Việc cần xử lý <small>· {{ array_sum($tasks['counts']) }} việc</small></h2>
    <p>Ưu tiên yêu cầu chờ lâu nhất. Một đơn có thể có nhiều việc; số liệu cập nhật khi tải lại trang.</p>
    <nav class="worklist-tabs" aria-label="Loại việc cần xử lý">
        @foreach(\App\Services\ViecCanXuLy::LABELS as $key => $label)
        <a href="{{ route('admin.dashboard', ['task' => $key]) }}#viec-can-xu-ly" @if($tasks['type'] === $key) aria-current="page" @endif><strong>{{ $tasks['counts'][$key] }}</strong>{{ $label }}</a>
        @endforeach
    </nav>
    @if($tasks['type'] === 'payment')<p>Chỉ gồm đơn khách đã báo chuyển khoản và còn thiếu tiền. Kiểm tra bằng chứng trước khi xác nhận.</p>@endif
    @if($tasks['type'] === 'pickup')<p>Kiểm tra quãng đường và khả năng xe tiếp cận trước khi xác nhận hỗ trợ đón. Chỉ gồm yêu cầu đang chờ xử lý trước ngày khởi hành.</p>@endif
    @if($tasks['type'] === 'refund')<p>Đây là yêu cầu cần đối soát; trạng thái hủy không có nghĩa tiền đã được hoàn.</p>@endif
    @if($tasks['items']->isEmpty())
        <div class="worklist-empty">Không có việc đang chờ trong mục {{ mb_strtolower(\App\Services\ViecCanXuLy::LABELS[$tasks['type']]) }}.</div>
    @else
    <div class="worklist-table"><table><thead><tr><th>Đơn / khách hàng</th><th>Tour</th><th>Chờ từ</th><th>Thao tác</th></tr></thead><tbody>
        @foreach($tasks['items'] as $item)
        <tr><td><strong>#{{ $item->bookingId }}</strong><small>{{ $item->fullName }}</small></td><td>{{ $item->title }}<small>Khởi hành: {{ \Carbon\Carbon::parse($item->startDate)->format('d/m/Y') }}</small></td><td>{{ $item->waitingSince ? \Carbon\Carbon::parse($item->waitingSince)->format('d/m/Y H:i') : 'Chưa ghi nhận thời gian' }}</td><td><a href="{{ route('admin.booking-detail', ['id' => $item->bookingId]) }}">Mở đơn ↗</a></td></tr>
        @endforeach
    </tbody></table></div>
    @if($tasks['items']->hasPages())<nav class="worklist-pages" aria-label="Phân trang công việc"><span>@if($tasks['items']->previousPageUrl())<a href="{{ $tasks['items']->previousPageUrl() }}#viec-can-xu-ly">← Trang trước</a>@endif</span><span>Trang {{ $tasks['items']->currentPage() }} / {{ $tasks['items']->lastPage() }}</span><span>@if($tasks['items']->nextPageUrl())<a href="{{ $tasks['items']->nextPageUrl() }}#viec-can-xu-ly">Trang sau →</a>@endif</span></nav>@endif
    @endif
</section>
