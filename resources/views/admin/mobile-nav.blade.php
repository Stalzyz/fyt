@if(auth()->check())
@php
    $mUser = auth()->user();
    $mRole = $mUser->type;
    $isSuperAdmin = $mRole === 'super admin';
    $isMember = $mRole === 'trainee';
    $isCoach = $mRole === 'trainer';
    $isOwnerOrStaff = ! $isSuperAdmin && ! $isMember && ! $isCoach;
    $curRoute = \Request::route()?->getName() ?? '';
@endphp

{{-- Mobile Bottom Tab Bar (matches Bengrid Mobile App; hidden on desktop & print) --}}
<nav class="bg-mobile-tabbar d-print-none" aria-label="Mobile navigation">
    <a href="{{ route('dashboard') }}" class="bg-mobile-tab {{ in_array($curRoute, ['dashboard', 'home']) ? 'active' : '' }}">
        <i class="ti ti-smart-home"></i>
        <span>{{ __('Home') }}</span>
    </a>

    @if($isSuperAdmin)
        <a href="{{ route('users.index') }}" class="bg-mobile-tab {{ str_starts_with($curRoute, 'users.') ? 'active' : '' }}">
            <i class="ti ti-building-store"></i>
            <span>{{ __('Gyms') }}</span>
        </a>
        <a href="{{ route('subscriptions.index') }}" class="bg-mobile-tab {{ str_starts_with($curRoute, 'subscriptions.') ? 'active' : '' }}">
            <i class="ti ti-crown"></i>
            <span>{{ __('Plans') }}</span>
        </a>
        <a href="{{ route('subscription.transaction') }}" class="bg-mobile-tab {{ $curRoute === 'subscription.transaction' ? 'active' : '' }}">
            <i class="ti ti-receipt"></i>
            <span>{{ __('Billing') }}</span>
        </a>
    @elseif($isMember)
        <a href="{{ route('workouts.index') }}" class="bg-mobile-tab {{ str_starts_with($curRoute, 'workouts.') ? 'active' : '' }}">
            <i class="ti ti-barbell"></i>
            <span>{{ __('Workouts') }}</span>
        </a>
        <a href="{{ route('attendances.index') }}" class="bg-mobile-tab {{ str_starts_with($curRoute, 'attendances.') ? 'active' : '' }}">
            <i class="ti ti-calendar-check"></i>
            <span>{{ __('Visits') }}</span>
        </a>
        <a href="{{ route('invoices.index') }}" class="bg-mobile-tab {{ str_starts_with($curRoute, 'invoices.') ? 'active' : '' }}">
            <i class="ti ti-file-invoice"></i>
            <span>{{ __('Bills') }}</span>
        </a>
    @elseif($isCoach)
        <a href="{{ route('trainees.index') }}" class="bg-mobile-tab {{ str_starts_with($curRoute, 'trainees.') ? 'active' : '' }}">
            <i class="ti ti-users"></i>
            <span>{{ __('Members') }}</span>
        </a>
        <a href="{{ route('workouts.index') }}" class="bg-mobile-tab {{ str_starts_with($curRoute, 'workouts.') ? 'active' : '' }}">
            <i class="ti ti-barbell"></i>
            <span>{{ __('Workouts') }}</span>
        </a>
        <a href="{{ route('attendances.index') }}" class="bg-mobile-tab {{ str_starts_with($curRoute, 'attendances.') ? 'active' : '' }}">
            <i class="ti ti-calendar-check"></i>
            <span>{{ __('Check-Ins') }}</span>
        </a>
    @else
        <a href="{{ route('trainees.index') }}" class="bg-mobile-tab {{ str_starts_with($curRoute, 'trainees.') ? 'active' : '' }}">
            <i class="ti ti-users"></i>
            <span>{{ __('Members') }}</span>
        </a>
        <a href="{{ route('invoices.index') }}" class="bg-mobile-tab {{ str_starts_with($curRoute, 'invoices.') ? 'active' : '' }}">
            <i class="ti ti-file-invoice"></i>
            <span>{{ __('Invoices') }}</span>
        </a>
        <a href="{{ route('attendances.index') }}" class="bg-mobile-tab {{ str_starts_with($curRoute, 'attendances.') ? 'active' : '' }}">
            <i class="ti ti-qrcode"></i>
            <span>{{ __('Check-Ins') }}</span>
        </a>
    @endif

    <button type="button" class="bg-mobile-tab" onclick="var el=document.getElementById('mobile-collapse'); if(el){el.click();}">
        <i class="ti ti-layout-grid"></i>
        <span>{{ __('Modules') }}</span>
    </button>
</nav>

{{-- Signature Bottom-Right + FAB for Owner/Staff on Mobile Web (hidden on invoice detail & print) --}}
@if($isOwnerOrStaff && $curRoute !== 'invoices.show')
    <button type="button" class="bg-mobile-fab d-print-none" id="bgMobileFabBtn" aria-label="Quick Create">
        <i class="ti ti-plus"></i>
    </button>

    <div class="bg-mobile-quick-backdrop d-print-none" id="bgMobileQuickModal">
        <div class="bg-mobile-quick-card">
            <div class="bg-mobile-quick-head">
                <h6>{{ __('Quick Create') }}</h6>
                <button type="button" class="bg-mobile-quick-close" id="bgMobileQuickClose">
                    <i class="ti ti-x"></i>
                </button>
            </div>
            <a href="{{ route('trainees.index') }}" class="bg-mobile-quick-item">
                <span class="bg-mobile-quick-icon"><i class="ti ti-user-plus"></i></span>
                <span>{{ __('Add Member') }}</span>
            </a>
            <a href="{{ route('invoices.create') }}" class="bg-mobile-quick-item">
                <span class="bg-mobile-quick-icon"><i class="ti ti-file-invoice"></i></span>
                <span>{{ __('Create Invoice') }}</span>
            </a>
            <a href="{{ route('contact.index') }}" class="bg-mobile-quick-item">
                <span class="bg-mobile-quick-icon"><i class="ti ti-phone-plus"></i></span>
                <span>{{ __('New Lead / Enquiry') }}</span>
            </a>
            <a href="{{ route('attendances.index') }}" class="bg-mobile-quick-item">
                <span class="bg-mobile-quick-icon"><i class="ti ti-calendar-check"></i></span>
                <span>{{ __('Mark Check-In') }}</span>
            </a>
            <a href="{{ route('expense.index') }}" class="bg-mobile-quick-item">
                <span class="bg-mobile-quick-icon"><i class="ti ti-wallet"></i></span>
                <span>{{ __('Log Expense') }}</span>
            </a>
            <a href="{{ route('outlets.index') }}" class="bg-mobile-quick-item">
                <span class="bg-mobile-quick-icon"><i class="ti ti-qrcode"></i></span>
                <span>{{ __('Outlets & QR Posters') }}</span>
            </a>
        </div>
    </div>

    <script>
        (function () {
            var fab = document.getElementById('bgMobileFabBtn');
            var modal = document.getElementById('bgMobileQuickModal');
            var closeBtn = document.getElementById('bgMobileQuickClose');
            if (!fab || !modal) return;
            fab.addEventListener('click', function () { modal.classList.add('open'); });
            if (closeBtn) closeBtn.addEventListener('click', function () { modal.classList.remove('open'); });
            modal.addEventListener('click', function (e) { if (e.target === modal) modal.classList.remove('open'); });
        })();
    </script>
@endif
@endif
