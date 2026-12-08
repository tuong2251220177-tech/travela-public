@include('clients.blocks.chan-trang-chung')
<script src="{{ asset('clients/assets/js/jquery-3.6.0.min.js') }}"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

@if($bookingScripts ?? false)
    <script src="{{ asset('clients/assets/js/jquery.datetimepicker.full.min.js') }}"></script>
    <script src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"></script>
    <script src="{{ asset('clients/assets/js/custom-js.js?v=20260930-pickup-preview') }}"></script>
    <script src="{{ asset('clients/assets/js/bank-qr.js') }}"></script>
@endif
@include('clients.blocks.cau-hinh-tro-ly')
<script src="{{ asset('clients/assets/js/tour-stitch.js') }}"></script>
</body>
</html>
