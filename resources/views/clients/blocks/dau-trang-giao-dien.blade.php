<!DOCTYPE html>
<html lang="vi">
<head>
<script src="{{ asset('clients/assets/js/money-display.js?v=3') }}"></script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Travela</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('clients/assets/css/fontawesome-5.14.0.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <link rel="stylesheet" href="{{ asset('clients/assets/css/home-stitch.css') }}">
    <link rel="stylesheet" href="{{ asset('clients/assets/css/tour-stitch.css') }}">
    @if(($pageClass ?? '') === 'tour-detail-page pastel-detail')
    <link rel="stylesheet" href="{{ asset('clients/assets/css/detail-pastel.css?v=20260929-private-tour') }}">
    @endif
    @if(($pageClass ?? '') === 'booking-page pastel-booking')
    <link rel="stylesheet" href="{{ asset('clients/assets/css/booking-pastel.css?v=20261006-pickup-cards') }}">
    @endif
    @if(($pageClass ?? '') === 'order-page pastel-order')
    <link rel="stylesheet" href="{{ asset('clients/assets/css/order-pastel.css?v=20261007-trip-info') }}">
    @endif
@include('clients.blocks.kieu-dang-chung')
@if(($pageClass ?? '') === 'tour-detail-page pastel-detail')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/home-editorial.css?v=20261107-refined') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/detail-editorial.css?v=20261107') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/detail-stitch.css?v=20261108-rounded') }}">
@endif
@if(($pageClass ?? '') === 'booking-page pastel-booking')
<link rel="stylesheet" href="{{ asset('clients/assets/css/booking-refinement.css?v=20261031') }}">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/booking-stitch.css?v=20261108-rounded') }}">
@endif
@if(($pageClass ?? '') === 'order-page pastel-order')
<link rel="stylesheet" href="{{ asset('clients/assets/css/pickup-quote.css?v=20261007') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/order-refinement.css?v=20261010-3') }}">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/order-stitch.css?v=20261108-refined') }}">
@endif
@if(($pageClass ?? '') === 'history-page')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/history-stitch.css?v=20261108-status-colors') }}">
@endif
@if(($pageClass ?? '') === 'profile-page')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/profile-stitch.css?v=20261108-refined') }}">
@endif
@if(($pageClass ?? '') === 'notifications-page')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/notifications-stitch.css?v=20261108-readable') }}">
@endif
@if(($pageClass ?? '') === 'destinations-page')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/destinations-stitch.css?v=20261108-photos') }}">
@endif
@if(($pageClass ?? '') === 'about-page')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/about-stitch.css?v=20261108') }}">
@endif
@if(($pageClass ?? '') === 'contact-page')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/contact-stitch.css?v=20261109-photo') }}">
@endif
@if(($pageClass ?? '') === 'guides-page')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/guides-stitch.css?v=20261109-dialog') }}">
@endif
@if(($pageClass ?? '') === 'not-found-page')
<meta name="robots" content="noindex, follow">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/not-found-stitch.css?v=20261109-readable') }}">
@endif
@if(($pageClass ?? '') === 'help-center-page')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/help-center.css?v=20261109-photos') }}">
@endif
@if(($pageClass ?? '') === 'private-request-page')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/tour-rieng.css?v=20260929') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/private-request-stitch.css?v=20261109-refined') }}">
@endif
@if(($pageClass ?? '') === 'private-detail-page')
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/private-detail-stitch.css?v=20261109') }}">
@endif
<link rel="stylesheet" href="{{ asset('clients/assets/css/travela-text-contrast.css?v=20261108') }}">
@include('shared.brand-assets')
</head>
<body class="{{ $pageClass ?? 'tour-detail-page' }}{{ ($pageClass ?? '') === 'tour-detail-page pastel-detail' ? ' editorial-home editorial-detail' : '' }}">
<a class="skip-link" href="#main">Đến nội dung chính</a>
@include('clients.blocks.dieu-huong-giao-dien')
@if(session('error'))<div class="shell"><p class="page-notice" role="alert">{{ session('error') }}</p></div>@endif
@if(isset($errors) && $errors->any())<div class="shell"><div class="page-notice" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div></div>@endif
