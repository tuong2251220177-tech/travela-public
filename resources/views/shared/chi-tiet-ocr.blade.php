@php($ocrFields = json_decode($ocrItem->details ?? '[]', true) ?: [])
@if($ocrFields)
<div class="table-responsive" style="overflow-x:auto;margin:12px 0">
    <table class="table table-bordered" style="width:100%;min-width:480px;text-align:left">
        <thead><tr><th>Thông tin</th><th>OCR đọc được</th><th>Đơn yêu cầu</th><th>Kết quả</th></tr></thead>
        <tbody>@foreach($ocrFields as $field)
            <tr><th>{{ $field['label'] }}</th><td>{{ $field['read'] }}</td><td>{{ $field['expected'] }}</td><td>{{ $field['matched'] ? '✓ Khớp' : '⚠ Cần kiểm tra' }}</td></tr>
        @endforeach</tbody>
    </table>
</div>
@else
<p class="ocr-result__meta">Lần gửi này chưa có dữ liệu đọc chi tiết.</p>
@endif
@if($ocrItem->reviewedAt ?? null)
<p><strong>Phản hồi admin:</strong> {{ $ocrItem->reviewNote }} <small>({{ $ocrItem->reviewedAt }})</small></p>
@endif
