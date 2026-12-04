@php
    $admin_logo = getSettingsValByName('company_logo');
    $theme_mode = getSettingsValByName('theme_mode');
    $light_logo = getSettingsValByName('light_logo');

    $ids = parentId();
    $authUser = \App\Models\User::find($ids);
    $subscription = \App\Models\Subscription::find($authUser->subscription);
    $routeName = \Request::route()->getName();
    $pricing_feature_settings = getSettingsValByIdName(1, 'pricing_feature');
@endphp
<nav class="pc-sidebar">
    <div class="navbar-wrapper">
        <div class="m-header">
            <a href="{{ route('dashboard') }}" class="b-brand gm-brand-lockup" aria-label="GYMIT Dashboard">
                <span class="gm-brand-lockup__mark" aria-hidden="true">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 12h4l2.5-6 3 12 2.5-6H20"/>
                    </svg>
                </span>
                <span class="gm-brand-lockup__name">{{ !empty(getSettingsValByName('app_name')) ? strtoupper(getSettingsValByName('app_name')) : 'GYMIT' }}</span>
                <span class="gm-brand-lockup__badge">OS</span>
            </a>
        </div>
        <div class="navbar-content">
            <ul class="pc-navbar">

                {{-- ============ CONTROL ============ --}}
                <li class="pc-item pc-caption">
                    <label>{{ __('Control') }}</label>
                    <i class="ti ti-dashboard"></i>
                </li>
                <li class="pc-item {{ in_array($routeName, ['dashboard', 'home', '']) ? 'active' : '' }}">
                    <a href="{{ route('dashboard') }}" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-layout-dashboard"></i></span>
                        <span class="pc-mtext">{{ __('Overview') }}</span>
                    </a>
                </li>

                @if (\Auth::user()->type == 'super admin')
                    @if (Gate::check('manage user'))
                        <li class="pc-item {{ in_array($routeName, ['users.index', 'users.show']) ? 'active' : '' }}">
                            <a href="{{ route('users.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-building"></i></span>
                                <span class="pc-mtext">{{ __('Tenants') }}</span>
                            </a>
                        </li>
                    @endif
                @else
                    @if (Gate::check('manage user') || Gate::check('manage role') || Gate::check('manage logged history'))
                        <li class="pc-item pc-caption">
                            <label>{{ __('Team') }}</label>
                            <i class="ti ti-users"></i>
                        </li>
                        <li
                            class="pc-item pc-hasmenu {{ in_array($routeName, ['users.index', 'logged.history', 'role.index', 'role.create', 'role.edit']) ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-users-group"></i></span>
                                <span class="pc-mtext">{{ __('Staff & Access') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['users.index', 'logged.history', 'role.index', 'role.create', 'role.edit']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage user'))
                                    <li class="pc-item {{ in_array($routeName, ['users.index']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('users.index') }}"><span class="pc-micon"><i class="ti ti-user"></i></span>{{ __('Team Members') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage role'))
                                    <li class="pc-item {{ in_array($routeName, ['role.index', 'role.create', 'role.edit']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('role.index') }}"><span class="pc-micon"><i class="ti ti-key"></i></span>{{ __('Roles & Permissions') }}</a>
                                    </li>
                                @endif
                                @if ($pricing_feature_settings == 'off' || $subscription->enabled_logged_history == 1)
                                    @if (Gate::check('manage logged history'))
                                        <li class="pc-item {{ in_array($routeName, ['logged.history']) ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('logged.history') }}"><span class="pc-micon"><i class="ti ti-history"></i></span>{{ __('Activity Log') }}</a>
                                        </li>
                                    @endif
                                @endif
                            </ul>
                        </li>
                    @endif
                @endif

                {{-- ============ MEMBERS ============ --}}
                @if (Gate::check('manage trainee') ||
                        Gate::check('manage trainer') ||
                        Gate::check('manage membership') ||
                        Gate::check('manage attendance') ||
                        Gate::check('manage today attendance') ||
                        Gate::check('manage locker') ||
                        Gate::check('manage contact'))
                    <li class="pc-item pc-caption">
                        <label>{{ __('Members') }}</label>
                        <i class="ti ti-user"></i>
                    </li>

                    @if (Gate::check('manage trainee'))
                        <li class="pc-item {{ in_array($routeName, ['trainees.index', 'trainees.show']) ? 'active' : '' }}">
                            <a href="{{ route('trainees.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-user"></i></span>
                                <span class="pc-mtext">{{ __('Members') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage trainer'))
                        <li class="pc-item {{ in_array($routeName, ['trainers.index', 'trainers.show']) ? 'active' : '' }}">
                            <a href="{{ route('trainers.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-user-star"></i></span>
                                <span class="pc-mtext">{{ __('Coaches') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage membership'))
                        <li class="pc-item {{ in_array($routeName, ['membership.index', 'membership.show']) ? 'active' : '' }}">
                            <a href="{{ route('membership.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-id-badge"></i></span>
                                <span class="pc-mtext">{{ __('Membership Plans') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage attendance') || Gate::check('manage today attendance'))
                        <li
                            class="pc-item pc-hasmenu {{ in_array($routeName, ['attendances.index', 'today.attendance', 'bulk.attendance', 'qr.attendance.index', 'qr.attendance.scan']) ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-door-enter"></i></span>
                                <span class="pc-mtext">{{ __('Check-ins') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['attendances.index', 'today.attendance', 'bulk.attendance', 'qr.attendance.index', 'qr.attendance.scan']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage attendance'))
                                    <li class="pc-item {{ in_array($routeName, ['attendances.index']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('attendances.index') }}"><span class="pc-micon"><i class="ti ti-circle-check"></i></span>{{ __('All Check-ins') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('create attendance'))
                                    <li class="pc-item {{ in_array($routeName, ['qr.attendance.scan']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('qr.attendance.scan') }}"><span class="pc-micon"><i class="ti ti-scan"></i></span>{{ __('Scan QR') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage attendance'))
                                    <li class="pc-item {{ in_array($routeName, ['qr.attendance.index']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('qr.attendance.index') }}"><span class="pc-micon"><i class="ti ti-qrcode"></i></span>{{ __('QR Generator') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('create bulk attendance'))
                                    <li class="pc-item {{ in_array($routeName, ['bulk.attendance']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('bulk.attendance') }}"><span class="pc-micon"><i class="ti ti-list-check"></i></span>{{ __('Bulk Check-in') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage today attendance'))
                                    <li class="pc-item {{ in_array($routeName, ['today.attendance']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('today.attendance') }}"><span class="pc-micon"><i class="ti ti-calendar-check"></i></span>{{ __('Today') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    @if (Gate::check('manage locker'))
                        <li class="pc-item {{ in_array($routeName, ['locker.index']) ? 'active' : '' }}">
                            <a href="{{ route('locker.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-shield-lock"></i></span>
                                <span class="pc-mtext">{{ __('Lockers') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage contact'))
                        <li class="pc-item {{ in_array($routeName, ['contact.index']) ? 'active' : '' }}">
                            <a href="{{ route('contact.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-address-book"></i></span>
                                <span class="pc-mtext">{{ __('Contacts') }}</span>
                            </a>
                        </li>
                    @endif
                @endif

                {{-- ============ TRAINING ============ --}}
                @if (Gate::check('manage class') ||
                        Gate::check('manage workout') ||
                        Gate::check('manage today workout') ||
                        Gate::check('manage health update') ||
                        Gate::check('manage nutrition schedule') ||
                        Gate::check('manage event') ||
                        Gate::check('manage workout activity'))
                    <li class="pc-item pc-caption">
                        <label>{{ __('Training') }}</label>
                        <i class="ti ti-run"></i>
                    </li>

                    @if (Gate::check('manage class'))
                        <li class="pc-item {{ in_array($routeName, ['classes.index', 'classes.show']) ? 'active' : '' }}">
                            <a href="{{ route('classes.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-calendar"></i></span>
                                <span class="pc-mtext">{{ __('Classes') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage workout') || Gate::check('manage today workout'))
                        <li class="pc-item pc-hasmenu {{ in_array($routeName, ['workouts.index', 'today.workout']) ? 'active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-barbell"></i></span>
                                <span class="pc-mtext">{{ __('Programs') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['workouts.index', 'today.workout']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage workout'))
                                    <li class="pc-item {{ in_array($routeName, ['workouts.index']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('workouts.index') }}"><span class="pc-micon"><i class="ti ti-player-play"></i></span>{{ __('All Programs') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage today workout'))
                                    <li class="pc-item {{ in_array($routeName, ['today.workout']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('today.workout') }}"><span class="pc-micon"><i class="ti ti-calendar-today"></i></span>{{ __('Today') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    @if (Gate::check('manage workout activity'))
                        <li class="pc-item {{ in_array($routeName, ['activity.index']) ? 'active' : '' }}">
                            <a href="{{ route('activity.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-list-details"></i></span>
                                <span class="pc-mtext">{{ __('Exercises') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage health update'))
                        <li class="pc-item {{ in_array($routeName, ['health-update.index']) ? 'active' : '' }}">
                            <a href="{{ route('health-update.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-heart-rate-monitor"></i></span>
                                <span class="pc-mtext">{{ __('Health & Metrics') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage nutrition schedule'))
                        <li class="pc-item {{ in_array($routeName, ['nutrition-schedule.index']) ? 'active' : '' }}">
                            <a href="{{ route('nutrition-schedule.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-apple"></i></span>
                                <span class="pc-mtext">{{ __('Nutrition') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage event'))
                        <li class="pc-item {{ in_array($routeName, ['event.index']) ? 'active' : '' }}">
                            <a href="{{ route('event.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-calendar-event"></i></span>
                                <span class="pc-mtext">{{ __('Events') }}</span>
                            </a>
                        </li>
                    @endif
                @endif

                {{-- ============ REVENUE ============ --}}
                @if (Gate::check('manage invoice') ||
                        Gate::check('manage expense') ||
                        Gate::check('manage finance type') ||
                        Gate::check('manage product'))
                    <li class="pc-item pc-caption">
                        <label>{{ __('Revenue') }}</label>
                        <i class="ti ti-currency-dollar"></i>
                    </li>

                    @if (Gate::check('manage invoice') || Gate::check('manage expense'))
                        <li
                            class="pc-item pc-hasmenu {{ in_array($routeName, ['invoices.index', 'invoices.edit', 'invoices.create', 'invoices.show', 'expense.index']) ? ' pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-receipt"></i></span>
                                <span class="pc-mtext">{{ __('Billing') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['invoices.index', 'invoices.edit', 'invoices.create', 'invoices.show', 'expense.index']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage invoice'))
                                    <li class="pc-item {{ in_array($routeName, ['invoices.index', 'invoices.create', 'invoices.show', 'invoices.edit']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('invoices.index') }}"><span class="pc-micon"><i class="ti ti-file-invoice"></i></span>{{ __('Invoices') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage expense'))
                                    <li class="pc-item {{ in_array($routeName, ['expense.index']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('expense.index') }}"><span class="pc-micon"><i class="ti ti-receipt"></i></span>{{ __('Expenses') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    @if (Gate::check('manage finance type'))
                        <li class="pc-item {{ in_array($routeName, ['types.index']) ? 'active' : '' }}">
                            <a href="{{ route('types.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-tag"></i></span>
                                <span class="pc-mtext">{{ __('Categories') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage product'))
                        <li class="pc-item pc-hasmenu {{ in_array($routeName, ['product.index', 'product-booking.index']) ? ' pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-shopping-bag"></i></span>
                                <span class="pc-mtext">{{ __('Shop') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['product.index', 'product-booking.index']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage product'))
                                    <li class="pc-item {{ in_array($routeName, ['product.index']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('product.index') }}"><span class="pc-micon"><i class="ti ti-package"></i></span>{{ __('Products') }}</a>
                                    </li>
                                @endif
                                <li class="pc-item {{ in_array($routeName, ['product-booking.index']) ? 'active' : '' }}">
                                    <a class="pc-link" href="{{ route('product-booking.index') }}"><span class="pc-micon"><i class="ti ti-shopping-cart"></i></span>{{ __('Orders') }}</a>
                                </li>
                            </ul>
                        </li>
                    @endif

                @endif

                {{-- ============ COMMUNICATION / AUTOMATION ============ --}}
                @if (Gate::check('manage automation') || Gate::check('manage whatsapp') || Gate::check('manage email templates') || Gate::check('manage communication'))
                    <li class="pc-item pc-caption"><label>{{ __('Automation') }}</label><i class="ti ti-bolt"></i></li>
                    @if (Gate::check('manage automation'))
                        <li class="pc-item {{ request()->is('app/automation*') ? 'active' : '' }}"><a href="{{ route('automation.index') }}" class="pc-link"><span class="pc-micon"><i class="ti ti-bolt"></i></span><span class="pc-mtext">{{ __('Automation Centre') }}</span></a></li>
                    @endif
                    @if (Gate::check('manage whatsapp'))
                        <li class="pc-item pc-hasmenu {{ request()->is('app/communication/whatsapp*') ? 'pc-trigger active' : '' }}"><a href="#!" class="pc-link"><span class="pc-micon"><i class="ti ti-brand-whatsapp"></i></span><span class="pc-mtext">{{ __('WhatsApp') }}</span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a><ul class="pc-submenu"><li class="pc-item"><a class="pc-link" href="{{ route('communication.whatsapp.settings') }}"><span class="pc-micon"><i class="ti ti-settings"></i></span>{{ __('Cloud API') }}</a></li><li class="pc-item"><a class="pc-link" href="{{ route('communication.whatsapp.templates') }}"><span class="pc-micon"><i class="ti ti-template"></i></span>{{ __('Template Library') }}</a></li></ul></li>
                    @endif
                    @if (Gate::check('manage email templates'))
                        <li class="pc-item {{ request()->is('app/communication/email/templates*') ? 'active' : '' }}"><a href="{{ route('communication.email.templates') }}" class="pc-link"><span class="pc-micon"><i class="ti ti-mail"></i></span><span class="pc-mtext">{{ __('Email Templates') }}</span></a></li>
                    @endif
                    @if (Gate::check('manage communication'))
                        <li class="pc-item {{ request()->is('app/communication/logs*') ? 'active' : '' }}"><a href="{{ route('communication.logs') }}" class="pc-link"><span class="pc-micon"><i class="ti ti-history"></i></span><span class="pc-mtext">{{ __('Communication Logs') }}</span></a></li>
                    @endif
                @endif

                {{-- ============ WORKSPACE ============ --}}
                @if (Gate::check('manage category') ||
                        Gate::check('manage event type') ||
                        Gate::check('manage notification') ||
                        Gate::check('manage note') ||
                        Gate::check('manage FAQ') ||
                        Gate::check('manage Page') ||
                        Gate::check('manage account settings') ||
                        Gate::check('manage password settings') ||
                        Gate::check('manage general settings') ||
                        Gate::check('manage email settings') ||
                        Gate::check('manage payment settings') ||
                        Gate::check('manage company settings') ||
                        Gate::check('manage seo settings') ||
                        Gate::check('manage google recaptcha settings'))
                    <li class="pc-item pc-caption">
                        <label>{{ __('Workspace') }}</label>
                        <i class="ti ti-settings"></i>
                    </li>

                    @if (Gate::check('manage note'))
                        <li class="pc-item {{ in_array($routeName, ['note.index']) ? 'active' : '' }}">
                            <a href="{{ route('note.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-bulletin"></i></span>
                                <span class="pc-mtext">{{ __('Announcements') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage category'))
                        <li class="pc-item {{ in_array($routeName, ['category.index']) ? 'active' : '' }}">
                            <a href="{{ route('category.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-tags"></i></span>
                                <span class="pc-mtext">{{ __('Tags') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage event type'))
                        <li class="pc-item {{ in_array($routeName, ['event-type.index']) ? 'active' : '' }}">
                            <a href="{{ route('event-type.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-category"></i></span>
                                <span class="pc-mtext">{{ __('Event Types') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage notification'))
                        <li class="pc-item {{ in_array($routeName, ['notification.index']) ? 'active' : '' }}">
                            <a href="{{ route('notification.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-mail"></i></span>
                                <span class="pc-mtext">{{ __('Emails') }}</span>
                            </a>
                        </li>
                    @endif

                    {{-- CMS --}}
                    @if (Gate::check('manage FAQ') || Gate::check('manage Page'))
                        <li class="pc-item pc-hasmenu {{ in_array($routeName, ['homepage.index', 'FAQ.index', 'pages.index', 'footerSetting']) ? 'active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-layout-rows"></i></span>
                                <span class="pc-mtext">{{ __('Site Content') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['homepage.index', 'FAQ.index', 'pages.index', 'footerSetting']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage home page'))
                                    <li class="pc-item {{ in_array($routeName, ['homepage.index']) ? 'active' : '' }}">
                                        <a href="{{ route('homepage.index') }}" class="pc-link"><span class="pc-micon"><i class="ti ti-home"></i></span>{{ __('Landing') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage Page'))
                                    <li class="pc-item {{ in_array($routeName, ['pages.index']) ? 'active' : '' }}">
                                        <a href="{{ route('pages.index') }}" class="pc-link"><span class="pc-micon"><i class="ti ti-file-text"></i></span>{{ __('Pages') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage FAQ'))
                                    <li class="pc-item {{ in_array($routeName, ['FAQ.index']) ? 'active' : '' }}">
                                        <a href="{{ route('FAQ.index') }}" class="pc-link"><span class="pc-micon"><i class="ti ti-help-circle"></i></span>{{ __('FAQ') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage footer'))
                                    <li class="pc-item {{ in_array($routeName, ['footerSetting']) ? 'active' : '' }}">
                                        <a href="{{ route('footerSetting') }}" class="pc-link"><span class="pc-micon"><i class="ti ti-layout-navbar"></i></span>{{ __('Footer') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage auth page'))
                                    <li class="pc-item {{ in_array($routeName, ['authPage.index']) ? 'active' : '' }}">
                                        <a href="{{ route('authPage.index') }}" class="pc-link"><span class="pc-micon"><i class="ti ti-lock"></i></span>{{ __('Auth Pages') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    @if (Gate::check('manage account settings') ||
                            Gate::check('manage password settings') ||
                            Gate::check('manage general settings') ||
                            Gate::check('manage email settings') ||
                            Gate::check('manage payment settings') ||
                            Gate::check('manage company settings') ||
                            Gate::check('manage seo settings') ||
                            Gate::check('manage google recaptcha settings'))
                        <li class="pc-item {{ in_array($routeName, ['setting.index']) ? 'active' : '' }}">
                            <a href="{{ route('setting.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-adjustments"></i></span>
                                <span class="pc-mtext">{{ __('Settings') }}</span>
                            </a>
                        </li>
                    @endif
                @endif
            </ul>
            <div class="w-100 text-center">
                <div class="badge theme-version badge rounded-pill bg-light text-dark f-12"></div>
            </div>
        </div>
    </div>
</nav>
