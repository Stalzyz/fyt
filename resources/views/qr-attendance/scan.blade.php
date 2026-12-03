@extends('layouts.app')
@section('page-title')
    {{ __('Scan QR for admission') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active"><a href="#">{{ __('Scan QR for admission') }}</a></li>
    </ul>
@endsection
@section('content')
<div class="container-fluid" style="max-width: 960px;">
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h5 class="mb-1"><i class="ti ti-scan"></i> {{ __('Scan QR for admission') }}</h5>
                    <p class="text-muted mb-0">{{ __('Scan member, coach, or staff QR codes. Works with USB/Bluetooth QR scanners and browser camera.') }}</p>
                </div>
                @if(Gate::check('manage attendance'))
                    <a class="btn btn-secondary" href="{{ route('qr.attendance.index') }}"><i class="ti ti-qrcode"></i> {{ __('QR Generator') }}</a>
                @endif
            </div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form id="qrAttendanceScanForm" method="POST" action="{{ route('qr.attendance.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="qrAttendanceInput">{{ __('QR code') }}</label>
                    <input type="text" name="qr" id="qrAttendanceInput" class="form-control" autocomplete="off" autofocus
                        inputmode="none" placeholder="{{ __('Scan or paste signed QR token') }}" required maxlength="4096">
                    <div class="form-text">{{ __('USB/Bluetooth scanners can type directly into this field.') }}</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary"><i class="ti ti-check"></i> {{ __('Mark admission') }}</button>
                    <button type="button" class="btn btn-outline-primary" id="startCameraScan"><i class="ti ti-camera"></i> {{ __('Camera scan') }}</button>
                    <button type="button" class="btn btn-outline-secondary" id="stopCameraScan"><i class="ti ti-player-stop"></i> {{ __('Stop camera') }}</button>
                </div>
            </form>

            <div id="qrCameraPanel" class="mt-3 d-none">
                <video id="qrCameraVideo" class="w-100" style="max-height: 360px; background:#000;" playsinline muted></video>
                <div id="qrCameraStatus" class="form-text"></div>
            </div>
            <div id="qrScanResult" class="mt-3"></div>
        </div>
    </div>
</div>
<script src="{{ asset('js/qr-attendance-scanner.js') }}"></script>
@endsection
