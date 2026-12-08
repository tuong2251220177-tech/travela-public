@if (isset($proofs) && $proofs->isNotEmpty())
    <div class="my-3">
        <h5>Ảnh chuyển khoản đã gửi</h5>
        @foreach ($proofs as $proof)
            <div class="transfer-proof-card" style="padding:12px;margin:10px 0;border:1px solid #e6def3;border-radius:12px">
            <strong>{{ ($proof->isCorrection ?? false) ? 'Ảnh đính chính' : 'Ảnh chuyển khoản' }} #{{ $proof->id }}</strong>
            <a href="{{ route('transfer-proof', ['id' => $proof->id]) }}" target="_blank" rel="noopener" style="display:inline-block;margin:6px">
                <img src="{{ route('transfer-proof', ['id' => $proof->id]) }}" alt="Ảnh chuyển khoản gửi lúc {{ $proof->created_at }}" loading="lazy" style="width:120px;height:150px;object-fit:contain;border:1px solid #ddd;border-radius:8px">
                <small style="display:block">{{ \Carbon\Carbon::parse($proof->created_at)->format('d/m/Y H:i') }}</small>
            </a>
            @if($proof->isCorrection ?? false)
                <p><strong>{{ ['pending'=>'Chờ kiểm tra','checked'=>'Đã kiểm tra','resubmit'=>'Cần gửi lại'][$proof->correctionStatus] ?? 'Đang xử lý' }}</strong></p>
                @if($proof->correctionNote)<p>Phản hồi: {{ $proof->correctionNote }}</p>@endif
                @if($proof->correctionReviewedAt)<small>Kiểm tra lúc {{ \Carbon\Carbon::parse($proof->correctionReviewedAt)->format('d/m/Y H:i') }}</small>@endif
                @if(($proofReviewAdmin ?? false) && $proof->correctionStatus === 'pending')
                    <form action="{{ route('admin.proof-correction', $proof->id) }}" method="post">
                        @csrf
                        <label for="proof-note-{{ $proof->id }}">Phản hồi cho khách</label>
                        <textarea class="form-control" id="proof-note-{{ $proof->id }}" name="note" required minlength="5" maxlength="1000" placeholder="Kết quả kiểm tra hoặc lý do cần gửi lại"></textarea>
                        <button class="btn btn-primary" name="decision" value="checked">Đã kiểm tra ảnh</button>
                        <button class="btn btn-secondary" name="decision" value="resubmit">Yêu cầu gửi lại</button>
                        <small>Chỉ phản hồi ảnh; không ghi nhận tiền.</small>
                    </form>
                @endif
            @endif
            </div>
        @endforeach
        <p>Ảnh hỗ trợ đối chiếu; thanh toán được cập nhật sau khi nhân viên kiểm tra giao dịch.</p>
    </div>
@endif
