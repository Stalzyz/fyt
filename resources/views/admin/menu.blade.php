@php
    $ids = parentId();
    $authUser = \App\Models\User::find($ids);
    $subscription = $authUser ? \App\Models\Subscription::find($authUser->subscription) : null;
    $routeName = \Request::route()?->getName() ?? '';
    $pricing_feature_settings = getSettingsValByIdName(1, 'pricing_feature');
    $isSuperAdmin = \Auth::user()->type === 'super admin';
    $isMember = \Auth::user()->type === 'trainee';
    $isCoach = \Auth::user()->type === 'trainer';

    $attendanceRoutes = ['attendances.index', 'today.attendance', 'bulk.attendance', 'qr.attendance.index', 'biometric.index'];
    $trainingRoutes = ['workouts.index', 'today.workout', 'nutrition-schedule.index', 'health-update.index', 'activity.index'];
    $financeRoutes = ['invoices.index', 'invoices.create', 'invoices.edit', 'invoices.show', 'expense.index', 'types.index'];
    $facilityRoutes = ['locker.index', 'event.index', 'product.index', 'product-booking.index'];
    $commsRoutes = ['note.index'];
    $teamRoutes = ['outlets.index', 'users.index', 'logged.history', 'role.index', 'role.create', 'role.edit'];
    $settingsRoutes = ['setting.index', 'whitelabel.index', 'category.index', 'event-type.index', 'notification.index', 'subscriptions.index'];
    $cmsRoutes = ['homepage.index', 'FAQ.index', 'pages.index', 'footerSetting', 'authPage.index'];
    $couponRoutes = ['coupons.index', 'coupons.history'];
@endphp
<nav class="pc-sidebar">
    <div class="navbar-wrapper">
        <div class="m-header">
            @php
                $brandLogoUrl = gymLogoUrl(true);
                $brandAppName = !empty(getSettingsValByName('app_name')) ? getSettingsValByName('app_name') : 'Bengrid';
            @endphp
            <a href="{{ route('dashboard') }}" class="b-brand gm-brand-lockup" aria-label="{{ $brandAppName }} Dashboard">
                @if ($brandLogoUrl)
                    <img src="{{ $brandLogoUrl }}" alt="{{ $brandAppName }}" class="gm-brand-logo-img" />
                @else
                    <span class="gm-brand-lockup__mark" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 12h4l2.5-6 3 12 2.5-6H20"/>
                        </svg>
                    </span>
                    <span class="gm-brand-lockup__name">{{ strtoupper($brandAppName) }}</span>
                    <span class="gm-brand-lockup__badge">OS</span>
                @endif
            </a>
        </div>
        <div class="navbar-content">
            <ul class="pc-navbar">

                @if ($isSuperAdmin)
                    {{-- ============================================================
                         SUPER ADMIN — PLATFORM & TENANT MANAGEMENT ONLY
                         ============================================================ --}}
                    <li class="pc-item pc-caption gm-caption-first">
                        <label>{{ __('Platform') }}</label>
                    </li>
                    <li class="pc-item {{ in_array($routeName, ['dashboard', 'home', '']) ? 'active' : '' }}">
                        <a href="{{ route('dashboard') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-dashboard"></i></span>
                            <span class="pc-mtext">{{ __('Platform Overview') }}</span>
                        </a>
                    </li>
                    @if (Gate::check('manage user'))
                        <li class="pc-item {{ in_array($routeName, ['users.index', 'users.show']) ? 'active' : '' }}">
                            <a href="{{ route('users.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-building"></i></span>
                                <span class="pc-mtext">{{ __('Tenants') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage pricing packages') || Gate::check('manage pricing transation') || Gate::check('manage coupon'))
                        <li class="pc-item pc-caption">
                            <label>{{ __('Subscriptions & Billing') }}</label>
                        </li>
                        @if (Gate::check('manage pricing packages'))
                            <li class="pc-item {{ str_starts_with($routeName, 'subscriptions.') ? 'active' : '' }}">
                                <a href="{{ route('subscriptions.index') }}" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-package"></i></span>
                                    <span class="pc-mtext">{{ __('Subscription Plans') }}</span>
                                </a>
                            </li>
                        @endif
                        @if (Gate::check('manage pricing transation'))
                            <li class="pc-item {{ $routeName === 'subscription.transaction' ? 'active' : '' }}">
                                <a href="{{ route('subscription.transaction') }}" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-receipt"></i></span>
                                    <span class="pc-mtext">{{ __('Transactions') }}</span>
                                </a>
                            </li>
                        @endif
                        @if (Gate::check('manage coupon'))
                            @php $isCouponOpen = in_array($routeName, $couponRoutes); @endphp
                            <li class="pc-item pc-hasmenu {{ $isCouponOpen ? 'pc-trigger active' : '' }}">
                                <a href="#!" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-tag"></i></span>
                                    <span class="pc-mtext">{{ __('Coupons') }}</span>
                                    <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                                </a>
                                <ul class="pc-submenu" style="display: {{ $isCouponOpen ? 'block' : 'none' }}">
                                    <li class="pc-item {{ $routeName === 'coupons.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('coupons.index') }}"><span class="pc-micon"><i class="ti ti-tag"></i></span>{{ __('All Coupons') }}</a>
                                    </li>
                                    <li class="pc-item {{ $routeName === 'coupons.history' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('coupons.history') }}"><span class="pc-micon"><i class="ti ti-history"></i></span>{{ __('Coupon History') }}</a>
                                    </li>
                                </ul>
                            </li>
                        @endif
                    @endif

                    <li class="pc-item pc-caption">
                        <label>{{ __('Platform Administration') }}</label>
                    </li>
                    @if (Gate::check('manage FAQ') || Gate::check('manage Page') || Gate::check('manage home page'))
                        @php $isCmsOpen = in_array($routeName, $cmsRoutes); @endphp
                        <li class="pc-item pc-hasmenu {{ $isCmsOpen ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-layout"></i></span>
                                <span class="pc-mtext">{{ __('Site Content') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu" style="display: {{ $isCmsOpen ? 'block' : 'none' }}">
                                @if (Gate::check('manage home page'))
                                    <li class="pc-item {{ $routeName === 'homepage.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('homepage.index') }}"><span class="pc-micon"><i class="ti ti-home"></i></span>{{ __('Landing Page') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage Page'))
                                    <li class="pc-item {{ $routeName === 'pages.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('pages.index') }}"><span class="pc-micon"><i class="ti ti-file-text"></i></span>{{ __('Custom Pages') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage FAQ'))
                                    <li class="pc-item {{ $routeName === 'FAQ.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('FAQ.index') }}"><span class="pc-micon"><i class="ti ti-help"></i></span>{{ __('FAQ') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage footer'))
                                    <li class="pc-item {{ $routeName === 'footerSetting' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('footerSetting') }}"><span class="pc-micon"><i class="ti ti-layout"></i></span>{{ __('Footer') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage auth page'))
                                    <li class="pc-item {{ $routeName === 'authPage.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('authPage.index') }}"><span class="pc-micon"><i class="ti ti-lock"></i></span>{{ __('Auth Pages') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    @if (Gate::check('manage notification'))
                        <li class="pc-item {{ $routeName === 'notification.index' ? 'active' : '' }}">
                            <a href="{{ route('notification.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-bell"></i></span>
                                <span class="pc-mtext">{{ __('System Notifications') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage account settings') || Gate::check('manage general settings') || Gate::check('manage company settings'))
                        <li class="pc-item {{ request()->is('app/reviews*') ? 'active' : '' }}">
                            <a href="{{ route('gym.reviews.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-star"></i></span>
                                <span class="pc-mtext">{{ __('Review Studio Leads') }}</span>
                            </a>
                        </li>
                        <li class="pc-item {{ request()->is('app/mcp-connect*') ? 'active' : '' }}">
                            <a href="{{ route('mcp.connect.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-plug"></i></span>
                                <span class="pc-mtext">{{ __('Super Admin MCP') }}</span>
                            </a>
                        </li>
                        <li class="pc-item {{ $routeName === 'setting.index' ? 'active' : '' }}">
                            <a href="{{ route('setting.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-settings"></i></span>
                                <span class="pc-mtext">{{ __('Platform Settings') }}</span>
                            </a>
                        </li>
                    @endif

                @elseif ($isMember)
                    {{-- ============================================================
                         MEMBER (TRAINEE) — STRICT STANDALONE PERSONAL WORKSPACE
                         ============================================================ --}}
                    <li class="pc-item pc-caption gm-caption-first">
                        <label>{{ __('My Workspace') }}</label>
                    </li>
                    <li class="pc-item {{ in_array($routeName, ['dashboard', 'home', '']) ? 'active' : '' }}">
                        <a href="{{ route('dashboard') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-dashboard"></i></span>
                            <span class="pc-mtext">{{ __('My Dashboard') }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ $routeName === 'attendances.index' ? 'active' : '' }}">
                        <a href="{{ route('attendances.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-user-check"></i></span>
                            <span class="pc-mtext">{{ __('My Visits') }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ str_starts_with($routeName, 'classes.') ? 'active' : '' }}">
                        <a href="{{ route('classes.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-calendar-event"></i></span>
                            <span class="pc-mtext">{{ __('Classes') }}</span>
                        </a>
                    </li>

                    <li class="pc-item pc-caption">
                        <label>{{ __('Training & Health') }}</label>
                    </li>
                    <li class="pc-item {{ str_starts_with($routeName, 'workouts.') ? 'active' : '' }}">
                        <a href="{{ route('workouts.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-flame"></i></span>
                            <span class="pc-mtext">{{ __('My Workouts') }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ str_starts_with($routeName, 'nutrition-schedule.') ? 'active' : '' }}">
                        <a href="{{ route('nutrition-schedule.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-apple"></i></span>
                            <span class="pc-mtext">{{ __('My Diet Plan') }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ str_starts_with($routeName, 'health-update.') ? 'active' : '' }}">
                        <a href="{{ route('health-update.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-heart"></i></span>
                            <span class="pc-mtext">{{ __('Health & BMI') }}</span>
                        </a>
                    </li>

                    <li class="pc-item pc-caption">
                        <label>{{ __('Billing & Notices') }}</label>
                    </li>
                    <li class="pc-item {{ str_starts_with($routeName, 'invoices.') ? 'active' : '' }}">
                        <a href="{{ route('invoices.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-file-invoice"></i></span>
                            <span class="pc-mtext">{{ __('My Invoices') }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ str_starts_with($routeName, 'note.') ? 'active' : '' }}">
                        <a href="{{ route('note.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-bell"></i></span>
                            <span class="pc-mtext">{{ __('Notice Board') }}</span>
                        </a>
                    </li>

                @elseif ($isCoach)
                    {{-- ============================================================
                         COACH (TRAINER) — STRICT STANDALONE COACHING WORKSPACE
                         ============================================================ --}}
                    <li class="pc-item pc-caption gm-caption-first">
                        <label>{{ __('Coach Workspace') }}</label>
                    </li>
                    <li class="pc-item {{ in_array($routeName, ['dashboard', 'home', '']) ? 'active' : '' }}">
                        <a href="{{ route('dashboard') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-dashboard"></i></span>
                            <span class="pc-mtext">{{ __('Coach Dashboard') }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ str_starts_with($routeName, 'trainees.') ? 'active' : '' }}">
                        <a href="{{ route('trainees.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-users"></i></span>
                            <span class="pc-mtext">{{ __('My Members') }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ str_starts_with($routeName, 'classes.') ? 'active' : '' }}">
                        <a href="{{ route('classes.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-calendar-event"></i></span>
                            <span class="pc-mtext">{{ __('Classes & Schedule') }}</span>
                        </a>
                    </li>

                    <li class="pc-item pc-caption">
                        <label>{{ __('Check-Ins') }}</label>
                    </li>
                    <li class="pc-item {{ $routeName === 'today.attendance' ? 'active' : '' }}">
                        <a href="{{ route('today.attendance') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-clock"></i></span>
                            <span class="pc-mtext">{{ __('Today Check-ins') }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ $routeName === 'attendances.index' ? 'active' : '' }}">
                        <a href="{{ route('attendances.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-circle-check"></i></span>
                            <span class="pc-mtext">{{ __('Attendance Log') }}</span>
                        </a>
                    </li>

                    <li class="pc-item pc-caption">
                        <label>{{ __('Training Studio') }}</label>
                    </li>
                    <li class="pc-item {{ $routeName === 'workouts.index' ? 'active' : '' }}">
                        <a href="{{ route('workouts.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-flame"></i></span>
                            <span class="pc-mtext">{{ __('Workouts') }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ $routeName === 'today.workout' ? 'active' : '' }}">
                        <a href="{{ route('today.workout') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-flame"></i></span>
                            <span class="pc-mtext">{{ __("Today's Workouts") }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ str_starts_with($routeName, 'nutrition-schedule.') ? 'active' : '' }}">
                        <a href="{{ route('nutrition-schedule.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-apple"></i></span>
                            <span class="pc-mtext">{{ __('Diet Plans') }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ str_starts_with($routeName, 'health-update.') ? 'active' : '' }}">
                        <a href="{{ route('health-update.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-heart"></i></span>
                            <span class="pc-mtext">{{ __('Health & BMI') }}</span>
                        </a>
                    </li>
                    <li class="pc-item {{ str_starts_with($routeName, 'note.') ? 'active' : '' }}">
                        <a href="{{ route('note.index') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-bell"></i></span>
                            <span class="pc-mtext">{{ __('Notice Board') }}</span>
                        </a>
                    </li>

                @else
                    {{-- ============================================================
                         GYM OWNER & ADMIN STAFF WORKSPACE
                         ============================================================ --}}

                    {{-- ============ 1. HOME ============ --}}
                    <li class="pc-item pc-caption gm-caption-first">
                        <label>{{ __('Home') }}</label>
                    </li>
                    <li class="pc-item {{ in_array($routeName, ['dashboard', 'home', '']) ? 'active' : '' }}">
                        <a href="{{ route('dashboard') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-dashboard"></i></span>
                            <span class="pc-mtext">{{ __('Dashboard') }}</span>
                        </a>
                    </li>

                    {{-- ============ 2. FRONT DESK ============ --}}
                    @if (Gate::check('manage attendance') ||
                        Gate::check('manage today attendance') ||
                        Gate::check('manage trainee') ||
                        Gate::check('manage contact') ||
                        Gate::check('manage class'))
                        <li class="pc-item pc-caption">
                            <label>{{ __('Front Desk') }}</label>
                        </li>

                        @if (Gate::check('manage attendance') || Gate::check('manage today attendance'))
                            @php $isAttOpen = in_array($routeName, $attendanceRoutes); @endphp
                            <li class="pc-item pc-hasmenu {{ $isAttOpen ? 'pc-trigger active' : '' }}">
                                <a href="#!" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-scan"></i></span>
                                    <span class="pc-mtext">{{ __('Check-Ins') }}</span>
                                    <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                                </a>
                                <ul class="pc-submenu" style="display: {{ $isAttOpen ? 'block' : 'none' }}">
                                    @if (Gate::check('manage today attendance'))
                                        <li class="pc-item {{ $routeName === 'today.attendance' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('today.attendance') }}"><span class="pc-micon"><i class="ti ti-clock"></i></span>{{ __('Today Check-ins') }}</a>
                                        </li>
                                    @endif
                                    @if (Route::has('outlets.index') && Gate::check('manage attendance'))
                                        <li class="pc-item {{ $routeName === 'outlets.index' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('outlets.index') }}"><span class="pc-micon"><i class="ti ti-qrcode"></i></span>{{ __('Reception QR Poster') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('create bulk attendance'))
                                        <li class="pc-item {{ $routeName === 'bulk.attendance' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('bulk.attendance') }}"><span class="pc-micon"><i class="ti ti-list-check"></i></span>{{ __('Bulk Check-in') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage attendance'))
                                        <li class="pc-item {{ $routeName === 'attendances.index' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('attendances.index') }}"><span class="pc-micon"><i class="ti ti-circle-check"></i></span>{{ __('All Attendance') }}</a>
                                        </li>
                                    @endif
                                    @if (Route::has('qr.attendance.index') && Gate::check('manage attendance'))
                                        <li class="pc-item {{ $routeName === 'qr.attendance.index' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('qr.attendance.index') }}"><span class="pc-micon"><i class="ti ti-qrcode"></i></span>{{ __('QR Codes') }}</a>
                                        </li>
                                    @endif
                                    @if (Route::has('biometric.index') && Gate::check('manage attendance'))
                                        @php $bioAllowed = tenantHasFeature('enabled_biometric'); @endphp
                                        <li class="pc-item {{ $routeName === 'biometric.index' ? 'active' : '' }}">
                                            <a class="pc-link d-flex align-items-center justify-content-between" href="{{ $bioAllowed ? route('biometric.index') : route('subscriptions.index') }}">
                                                <span><span class="pc-micon"><i class="ti ti-fingerprint"></i></span>{{ __('Biometric Doors') }}</span>
                                                @if (! $bioAllowed)<i class="ti ti-lock text-warning small"></i>@endif
                                            </a>
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif

                        @if (Gate::check('manage trainee'))
                            <li class="pc-item {{ str_starts_with($routeName, 'trainees.') ? 'active' : '' }}">
                                <a href="{{ route('trainees.index') }}" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-users"></i></span>
                                    <span class="pc-mtext">{{ __('Members') }}</span>
                                </a>
                            </li>
                        @endif

                        @if (Gate::check('manage contact'))
                            @php $crmAllowed = tenantHasFeature('enabled_crm_leads'); @endphp
                            <li class="pc-item {{ str_starts_with($routeName, 'contact.') ? 'active' : '' }}">
                                <a href="{{ $crmAllowed ? route('contact.index') : route('subscriptions.index') }}" class="pc-link d-flex align-items-center justify-content-between">
                                    <span><span class="pc-micon"><i class="ti ti-phone"></i></span><span class="pc-mtext">{{ __('Enquiries & Leads') }}</span></span>
                                    @if (! $crmAllowed)<i class="ti ti-lock text-warning small"></i>@endif
                                </a>
                            </li>
                        @endif

                        @if (Gate::check('manage class'))
                            @php $classesAllowed = tenantHasFeature('enabled_classes'); @endphp
                            <li class="pc-item {{ str_starts_with($routeName, 'classes.') ? 'active' : '' }}">
                                <a href="{{ $classesAllowed ? route('classes.index') : route('subscriptions.index') }}" class="pc-link d-flex align-items-center justify-content-between">
                                    <span><span class="pc-micon"><i class="ti ti-calendar"></i></span><span class="pc-mtext">{{ __('Classes & Schedule') }}</span></span>
                                    @if (! $classesAllowed)<i class="ti ti-lock text-warning small"></i>@endif
                                </a>
                            </li>
                        @endif
                    @endif

                    {{-- ============ 3. COACHING & TRAINING ============ --}}
                    @if (Gate::check('manage trainer') ||
                        Gate::check('manage workout') ||
                        Gate::check('manage today workout') ||
                        Gate::check('manage nutrition schedule') ||
                        Gate::check('manage health update') ||
                        Gate::check('manage workout activity'))
                        <li class="pc-item pc-caption">
                            <label>{{ __('Coaching & Training') }}</label>
                        </li>

                        @if (Gate::check('manage trainer'))
                            <li class="pc-item {{ str_starts_with($routeName, 'trainers.') ? 'active' : '' }}">
                                <a href="{{ route('trainers.index') }}" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-award"></i></span>
                                    <span class="pc-mtext">{{ __('Coaches') }}</span>
                                </a>
                            </li>
                        @endif

                        @if (Gate::check('manage workout') || Gate::check('manage today workout') || Gate::check('manage nutrition schedule') || Gate::check('manage health update') || Gate::check('manage workout activity'))
                            @php
                                $isTrainingOpen = in_array($routeName, $trainingRoutes)
                                    || str_starts_with($routeName, 'workouts.')
                                    || str_starts_with($routeName, 'nutrition-schedule.')
                                    || str_starts_with($routeName, 'health-update.')
                                    || str_starts_with($routeName, 'activity.');
                            @endphp
                            <li class="pc-item pc-hasmenu {{ $isTrainingOpen ? 'pc-trigger active' : '' }}">
                                <a href="#!" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-activity"></i></span>
                                    <span class="pc-mtext">{{ __('Training Studio') }}</span>
                                    <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                                </a>
                                <ul class="pc-submenu" style="display: {{ $isTrainingOpen ? 'block' : 'none' }}">
                                    @if (Gate::check('manage workout'))
                                        <li class="pc-item {{ str_starts_with($routeName, 'workouts.') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('workouts.index') }}"><span class="pc-micon"><i class="ti ti-trophy"></i></span>{{ __('Workout Plans') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage today workout'))
                                        <li class="pc-item {{ $routeName === 'today.workout' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('today.workout') }}"><span class="pc-micon"><i class="ti ti-calendar-time"></i></span>{{ __('Today Workouts') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage nutrition schedule'))
                                        <li class="pc-item {{ str_starts_with($routeName, 'nutrition-schedule.') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('nutrition-schedule.index') }}"><span class="pc-micon"><i class="ti ti-apple"></i></span>{{ __('Diet & Nutrition') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage health update'))
                                        <li class="pc-item {{ str_starts_with($routeName, 'health-update.') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('health-update.index') }}"><span class="pc-micon"><i class="ti ti-activity"></i></span>{{ __('Body Metrics') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage workout activity'))
                                        <li class="pc-item {{ str_starts_with($routeName, 'activity.') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('activity.index') }}"><span class="pc-micon"><i class="ti ti-list"></i></span>{{ __('Exercise Library') }}</a>
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                    @endif

                    {{-- ============ 4. REVENUE & BILLING ============ --}}
                    @if (Gate::check('manage membership') || Gate::check('manage invoice') || Gate::check('manage expense') || Gate::check('manage finance type') || Gate::check('manage locker') || Gate::check('manage event') || Gate::check('manage product'))
                        <li class="pc-item pc-caption">
                            <label>{{ __('Revenue & Billing') }}</label>
                        </li>

                        @if (Gate::check('manage membership'))
                            <li class="pc-item {{ str_starts_with($routeName, 'membership.') ? 'active' : '' }}">
                                <a href="{{ route('membership.index') }}" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-id"></i></span>
                                    <span class="pc-mtext">{{ __('Membership Plans') }}</span>
                                </a>
                            </li>
                        @endif

                        @if (Gate::check('manage invoice') || Gate::check('manage expense') || Gate::check('manage finance type'))
                            @php
                                $isFinanceOpen = in_array($routeName, $financeRoutes)
                                    || str_starts_with($routeName, 'invoices.')
                                    || str_starts_with($routeName, 'expense.')
                                    || str_starts_with($routeName, 'types.');
                            @endphp
                            <li class="pc-item pc-hasmenu {{ $isFinanceOpen ? 'pc-trigger active' : '' }}">
                                <a href="#!" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-receipt"></i></span>
                                    <span class="pc-mtext">{{ __('Finance') }}</span>
                                    <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                                </a>
                                <ul class="pc-submenu" style="display: {{ $isFinanceOpen ? 'block' : 'none' }}">
                                    @if (Gate::check('manage invoice'))
                                        <li class="pc-item {{ str_starts_with($routeName, 'invoices.') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('invoices.index') }}"><span class="pc-micon"><i class="ti ti-file-invoice"></i></span>{{ __('Invoices & Payments') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage expense'))
                                        @php $expAllowed = tenantHasFeature('enabled_expenses'); @endphp
                                        <li class="pc-item {{ str_starts_with($routeName, 'expense.') ? 'active' : '' }}">
                                            <a class="pc-link d-flex align-items-center justify-content-between" href="{{ $expAllowed ? route('expense.index') : route('subscriptions.index') }}">
                                                <span><span class="pc-micon"><i class="ti ti-cash"></i></span>{{ __('Expenses') }}</span>
                                                @if (! $expAllowed)<i class="ti ti-lock text-warning small"></i>@endif
                                            </a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage finance type'))
                                        <li class="pc-item {{ str_starts_with($routeName, 'types.') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('types.index') }}"><span class="pc-micon"><i class="ti ti-tag"></i></span>{{ __('Billing Categories') }}</a>
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif

                        @if (Gate::check('manage locker') || Gate::check('manage event') || Gate::check('manage product'))
                            @php
                                $isFacilityOpen = in_array($routeName, $facilityRoutes)
                                    || str_starts_with($routeName, 'locker.')
                                    || str_starts_with($routeName, 'event.')
                                    || str_starts_with($routeName, 'product');
                            @endphp
                            <li class="pc-item pc-hasmenu {{ $isFacilityOpen ? 'pc-trigger active' : '' }}">
                                <a href="#!" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-building-store"></i></span>
                                    <span class="pc-mtext">{{ __('Facility & Retail') }}</span>
                                    <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                                </a>
                                <ul class="pc-submenu" style="display: {{ $isFacilityOpen ? 'block' : 'none' }}">
                                    @if (Gate::check('manage locker'))
                                        <li class="pc-item {{ str_starts_with($routeName, 'locker.') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('locker.index') }}"><span class="pc-micon"><i class="ti ti-lock"></i></span>{{ __('Lockers') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage event'))
                                        <li class="pc-item {{ str_starts_with($routeName, 'event.') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('event.index') }}"><span class="pc-micon"><i class="ti ti-calendar-event"></i></span>{{ __('Events') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage product'))
                                        <li class="pc-item {{ $routeName === 'product.index' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('product.index') }}"><span class="pc-micon"><i class="ti ti-package"></i></span>{{ __('Shop Products') }}</a>
                                        </li>
                                        <li class="pc-item {{ $routeName === 'product-booking.index' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('product-booking.index') }}"><span class="pc-micon"><i class="ti ti-shopping-cart"></i></span>{{ __('Orders') }}</a>
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                    @endif

                    {{-- ============ 5. GROWTH & AUTOMATION ============ --}}
                    @if (Gate::check('manage automation') || Gate::check('manage whatsapp') || Gate::check('manage email templates') || Gate::check('manage communication') || Gate::check('manage note'))
                        <li class="pc-item pc-caption">
                            <label>{{ __('Growth & Automation') }}</label>
                        </li>

                        @if (Gate::check('manage automation'))
                            @php $autoAllowed = tenantHasFeature('enabled_automation'); @endphp
                            <li class="pc-item {{ request()->is('app/automation*') ? 'active' : '' }}">
                                <a href="{{ $autoAllowed ? route('automation.index') : route('subscriptions.index') }}" class="pc-link d-flex align-items-center justify-content-between">
                                    <span><span class="pc-micon"><i class="ti ti-bolt"></i></span><span class="pc-mtext">{{ __('Automation Studio') }}</span></span>
                                    @if (! $autoAllowed)<i class="ti ti-lock text-warning small"></i>@endif
                                </a>
                            </li>
                        @endif

                        <li class="pc-item {{ request()->is('app/reviews*') ? 'active' : '' }}">
                            <a href="{{ route('gym.reviews.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-star"></i></span>
                                <span class="pc-mtext">{{ __('Review Studio') }}</span>
                            </a>
                        </li>
                        <li class="pc-item {{ request()->is('app/mcp-connect*') ? 'active' : '' }}">
                            <a href="{{ route('mcp.connect.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-plug"></i></span>
                                <span class="pc-mtext">{{ __('AI & MCP Connectors') }}</span>
                            </a>
                        </li>

                        @if (Gate::check('manage whatsapp') || Gate::check('manage email templates') || Gate::check('manage communication') || Gate::check('manage note'))
                            @php
                                $isCommsOpen = request()->is('app/communication*') || in_array($routeName, $commsRoutes);
                            @endphp
                            <li class="pc-item pc-hasmenu {{ $isCommsOpen ? 'pc-trigger active' : '' }}">
                                <a href="#!" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-message"></i></span>
                                    <span class="pc-mtext">{{ __('Communications') }}</span>
                                    <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                                </a>
                                <ul class="pc-submenu" style="display: {{ $isCommsOpen ? 'block' : 'none' }}">
                                    @if (Gate::check('manage whatsapp'))
                                        @php $waAllowed = tenantHasFeature('enabled_whatsapp'); @endphp
                                        <li class="pc-item {{ request()->is('app/communication/whatsapp/settings*') ? 'active' : '' }}">
                                            <a class="pc-link d-flex align-items-center justify-content-between" href="{{ $waAllowed ? route('communication.whatsapp.settings') : route('subscriptions.index') }}">
                                                <span><span class="pc-micon"><i class="ti ti-brand-whatsapp"></i></span>{{ __('WhatsApp API') }}</span>
                                                @if (! $waAllowed)<i class="ti ti-lock text-warning small"></i>@endif
                                            </a>
                                        </li>
                                        <li class="pc-item {{ request()->is('app/communication/whatsapp/templates*') ? 'active' : '' }}">
                                            <a class="pc-link d-flex align-items-center justify-content-between" href="{{ $waAllowed ? route('communication.whatsapp.templates') : route('subscriptions.index') }}">
                                                <span><span class="pc-micon"><i class="ti ti-file-text"></i></span>{{ __('WhatsApp Templates') }}</span>
                                                @if (! $waAllowed)<i class="ti ti-lock text-warning small"></i>@endif
                                            </a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage email templates'))
                                        <li class="pc-item {{ request()->is('app/communication/email/templates*') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('communication.email.templates') }}"><span class="pc-micon"><i class="ti ti-mail"></i></span>{{ __('Email Templates') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage communication'))
                                        <li class="pc-item {{ request()->is('app/communication/logs*') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('communication.logs') }}"><span class="pc-micon"><i class="ti ti-history"></i></span>{{ __('Delivery Logs') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage note'))
                                        <li class="pc-item {{ $routeName === 'note.index' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('note.index') }}"><span class="pc-micon"><i class="ti ti-notes"></i></span>{{ __('Notice Board') }}</a>
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                    @endif

                    {{-- ============ 6. GYM SETUP ============ --}}
                    @if (\Auth::user()->type === 'owner' ||
                            Gate::check('manage user') ||
                            Gate::check('manage role') ||
                            Gate::check('manage category') ||
                            Gate::check('manage event type') ||
                            Gate::check('manage notification') ||
                            Gate::check('manage account settings') ||
                            Gate::check('manage general settings') ||
                            Gate::check('manage company settings'))
                        <li class="pc-item pc-caption">
                            <label>{{ __('Gym Setup') }}</label>
                        </li>

                        @if (\Auth::user()->type === 'owner' || Gate::check('manage user') || Gate::check('manage role') || Gate::check('manage logged history'))
                            @php $isTeamOpen = in_array($routeName, $teamRoutes) || str_starts_with($routeName, 'outlets.'); @endphp
                            <li class="pc-item pc-hasmenu {{ $isTeamOpen ? 'pc-trigger active' : '' }}">
                                <a href="#!" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-building"></i></span>
                                    <span class="pc-mtext">{{ __('Team & Branches') }}</span>
                                    <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                                </a>
                                <ul class="pc-submenu" style="display: {{ $isTeamOpen ? 'block' : 'none' }}">
                                    @if (\Auth::user()->type === 'owner')
                                        <li class="pc-item {{ str_starts_with($routeName, 'outlets.') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('outlets.index') }}"><span class="pc-micon"><i class="ti ti-map-pin"></i></span>{{ __('Outlets & Branches') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage user'))
                                        <li class="pc-item {{ $routeName === 'users.index' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('users.index') }}"><span class="pc-micon"><i class="ti ti-user"></i></span>{{ __('Staff Members') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage role'))
                                        @php $rolesAllowed = tenantHasFeature('enabled_custom_roles'); @endphp
                                        <li class="pc-item {{ in_array($routeName, ['role.index', 'role.create', 'role.edit']) ? 'active' : '' }}">
                                            <a class="pc-link d-flex align-items-center justify-content-between" href="{{ $rolesAllowed ? route('role.index') : route('subscriptions.index') }}">
                                                <span><span class="pc-micon"><i class="ti ti-key"></i></span>{{ __('Roles & Permissions') }}</span>
                                                @if (! $rolesAllowed)<i class="ti ti-lock text-warning small"></i>@endif
                                            </a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage logged history'))
                                        @php $logAllowed = tenantHasFeature('enabled_logged_history'); @endphp
                                        <li class="pc-item {{ $routeName === 'logged.history' ? 'active' : '' }}">
                                            <a class="pc-link d-flex align-items-center justify-content-between" href="{{ $logAllowed ? route('logged.history') : route('subscriptions.index') }}">
                                                <span><span class="pc-micon"><i class="ti ti-history"></i></span>{{ __('Activity Log') }}</span>
                                                @if (! $logAllowed)<i class="ti ti-lock text-warning small"></i>@endif
                                            </a>
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif

                        @if (Gate::check('manage account settings') || Gate::check('manage general settings') || Gate::check('manage company settings') || Gate::check('manage category') || Gate::check('manage event type') || Gate::check('manage notification') || (\Auth::user()->type === 'owner' && Gate::check('buy pricing packages')))
                            @php $isSettingsOpen = in_array($routeName, $settingsRoutes) || str_starts_with($routeName, 'subscriptions.'); @endphp
                            <li class="pc-item pc-hasmenu {{ $isSettingsOpen ? 'pc-trigger active' : '' }}">
                                <a href="#!" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-settings"></i></span>
                                    <span class="pc-mtext">{{ __('Settings') }}</span>
                                    <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                                </a>
                                <ul class="pc-submenu" style="display: {{ $isSettingsOpen ? 'block' : 'none' }}">
                                    @if (Gate::check('manage account settings') || Gate::check('manage general settings') || Gate::check('manage company settings'))
                                        <li class="pc-item {{ $routeName === 'setting.index' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('setting.index') }}"><span class="pc-micon"><i class="ti ti-adjustments"></i></span>{{ __('Organisation Settings') }}</a>
                                        </li>
                                        @if (\Auth::user()->type === 'owner')
                                            <li class="pc-item {{ $routeName === 'whitelabel.index' ? 'active' : '' }}">
                                                <a class="pc-link" href="{{ route('whitelabel.index') }}"><span class="pc-micon"><i class="ti ti-world"></i></span>{{ __('White-Label & CRM Webhooks') }}</a>
                                            </li>
                                        @endif
                                    @endif
                                    @if (Gate::check('manage category'))
                                        <li class="pc-item {{ $routeName === 'category.index' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('category.index') }}"><span class="pc-micon"><i class="ti ti-tag"></i></span>{{ __('Categories') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage event type'))
                                        <li class="pc-item {{ $routeName === 'event-type.index' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('event-type.index') }}"><span class="pc-micon"><i class="ti ti-list"></i></span>{{ __('Event Types') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage notification'))
                                        <li class="pc-item {{ $routeName === 'notification.index' ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('notification.index') }}"><span class="pc-micon"><i class="ti ti-bell"></i></span>{{ __('System Notifications') }}</a>
                                        </li>
                                    @endif
                                    @if (\Auth::user()->type === 'owner' && Gate::check('buy pricing packages'))
                                        <li class="pc-item {{ str_starts_with($routeName, 'subscriptions.') ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('subscriptions.index') }}"><span class="pc-micon"><i class="ti ti-crown"></i></span>{{ __('Subscription Plan') }}</a>
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                    @endif
                    @if (Route::has('help.center'))
                        <li class="pc-item {{ $routeName === 'help.center' ? 'active' : '' }}">
                            <a href="{{ route('help.center') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-book"></i></span>
                                <span class="pc-mtext">{{ __('Help & Demo Guides') }}</span>
                            </a>
                        </li>
                    @endif
                @endif
            </ul>
        </div>
        <div class="gm-sidebar-footer">
            <div class="gm-sidebar-user">
                {!! userAvatarHtml(\Auth::user(), 'gm-avatar-sm gm-sidebar-user__avatar') !!}
                <div class="gm-sidebar-user__meta">
                    <div class="gm-sidebar-user__name text-truncate">{{ \Auth::user()->name }}</div>
                    @php
                        $roleLabel = match (\Auth::user()->type) {
                            'trainee' => __('Member'),
                            'trainer' => __('Coach'),
                            default => ucfirst(\Auth::user()->type),
                        };
                    @endphp
                    <div class="gm-sidebar-user__role text-truncate">{{ $roleLabel }}</div>
                </div>
                <a href="{{ route('logout') }}" class="gm-sidebar-user__logout"
                    title="{{ __('Logout') }}" aria-label="{{ __('Logout') }}"
                    onclick="event.preventDefault(); document.getElementById('frm-logout').submit();">
                    <i class="ti ti-logout"></i>
                </a>
            </div>
        </div>
    </div>
</nav>
