@php($profileChanges=$profileHistory->get($passenger->bookingId.':'.$passenger->passengerNumber,collect()))
@if($profileChanges->isNotEmpty())<details style="margin-top:10px;min-width:220px"><summary>Lịch sử bổ sung thông tin ({{ $profileChanges->count() }})</summary>
@foreach($profileChanges as $change)
@php($before=json_decode($change->before_data,true)) @php($after=json_decode($change->after_data,true))
<div style="border-bottom:1px solid #eee;padding:12px 0"><strong>Chủ đơn #{{ $change->userId }}</strong><br>{{ \Carbon\Carbon::parse($change->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s') }}
@foreach(['nationality'=>'Quốc tịch','preferredLanguage'=>'Ngôn ngữ','documentType'=>'Loại giấy tờ','documentNumber'=>'Số giấy tờ'] as $field=>$label)
@if(($before[$field] ?? null)!==($after[$field] ?? null))<p style="overflow-wrap:anywhere">{{ $label }}: {{ $before[$field] ?: 'Chưa cung cấp' }} → {{ $after[$field] ?: 'Chưa cung cấp' }}</p>@endif
@endforeach</div>@endforeach</details>@endif
