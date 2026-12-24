@php
    $users = \Auth::user();
    $profile = asset(Storage::url('upload/profile'));
@endphp

<header class="pc-header">
    <div class="header-wrapper"><!-- [Mobile Media Block] start -->
        <div class="me-auto pc-mob-drp">
            <ul class="list-unstyled">
                <li class="pc-h-item header-mobile-collapse">
                    <a href="#" class="pc-head-link head-link-secondary ms-0" id="sidebar-hide">
                        <i class="ti ti-menu-2"></i>
                    </a>
                </li>
                <li class="pc-h-item pc-sidebar-popup">
                    <a href="#" class="pc-head-link head-link-secondary ms-0" id="mobile-collapse">
                        <i class="ti ti-menu-2"></i>
                    </a>
                </li>
                @php
                    $mobileLogoUrl = gymLogoUrl(true);
                    $mobileAppName = !empty(getSettingsValByName('app_name')) ? getSettingsValByName('app_name') : 'Bengrid';
                @endphp
                <li class="pc-h-item d-inline-flex d-lg-none align-items-center ms-2">
                    <a href="{{ route('dashboard') }}" class="gm-mobile-header-logo" aria-label="{{ $mobileAppName }}">
                        @if ($mobileLogoUrl)
                            <img src="{{ $mobileLogoUrl }}" alt="{{ $mobileAppName }}" />
                        @else
                            <span class="fw-bold text-white">{{ $mobileAppName }}</span>
                        @endif
                    </a>
                </li>
                <li class="pc-h-item d-none d-md-inline-flex align-items-center ms-2">
                    @php
                        $hdrUser = \Auth::user();
                        $hdrRole = $hdrUser->type;
                        $hdrTenantCode = '#GYM-' . str_pad((string) parentId(), 4, '0', STR_PAD_LEFT);
                        if ($hdrRole === 'super admin') {
                            $hdrWorkspaceLabel = __('Platform Super Admin');
                        } elseif ($hdrRole === 'trainee') {
                            $hdrWorkspaceLabel = $hdrUser->name . "'s " . __('Workspace · Member');
                        } elseif ($hdrRole === 'trainer') {
                            $hdrWorkspaceLabel = __('Coach') . ' ' . $hdrUser->name . ' · ' . $hdrTenantCode;
                        } else {
                            $hdrWorkspaceLabel = $mobileAppName . ' · ' . $hdrTenantCode;
                        }
                    @endphp
                    <span class="gm-topbar-env" title="{{ $hdrWorkspaceLabel }}">
                        <span class="gm-topbar-env__dot" aria-hidden="true"></span>
                        <span>{{ $hdrWorkspaceLabel }}</span>
                    </span>
                </li>

            </ul>
        </div>
        <!-- [Mobile Media Block end] -->
        <div class="ms-auto">
            <ul class="list-unstyled">
                @if (\Auth::user()->type === 'owner')
                    <li class="pc-h-item me-2" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Setup Checklist') }}" data-bs-placement="bottom">
                        <a href="{{ route('onboarding.index') }}"
                           class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1 bg-hdr-checklist"
                           aria-label="{{ __('Setup Checklist') }}">
                            <i class="ti ti-list-check"></i>
                            <span class="d-none d-md-inline">{{ __('Setup Checklist') }}</span>
                        </a>
                    </li>
                @endif
                @if (\Auth::user()->type !== 'super admin' && \Auth::user()->type !== 'trainee' && Route::has('help.center'))
                    <li class="pc-h-item me-2" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Help & Demo Guides') }}" data-bs-placement="bottom">
                        <a href="{{ route('help.center') }}"
                           class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"
                           aria-label="{{ __('Help & Demo Guides') }}">
                            <i class="ti ti-help"></i>
                            <span class="d-none d-lg-inline">{{ __('Guide') }}</span>
                        </a>
                    </li>
                @endif
                @if (\Auth::user()->type !== 'super admin' && \Auth::user()->type !== 'trainee')
                    <li class="dropdown pc-h-item me-2 bg-hdr-quickcreate">
                        <a class="btn btn-sm btn-primary dropdown-toggle arrow-none d-inline-flex align-items-center gap-1"
                           data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false">
                            <i class="ti ti-plus"></i>
                            <span class="d-none d-sm-inline">{{ __('Quick Create') }}</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end pc-h-dropdown">
                            @if (Gate::check('create trainee') || Gate::check('create user'))
                                <a class="dropdown-item" href="{{ route('trainees.create') }}">
                                    <i class="ti ti-user-plus me-2"></i>{{ __('Add Member') }}
                                </a>
                            @endif
                            @if (Gate::check('create trainer') || Gate::check('create user'))
                                <a class="dropdown-item" href="{{ route('trainers.create') }}">
                                    <i class="ti ti-award me-2"></i>{{ __('Add Coach') }}
                                </a>
                            @endif
                            @if (Gate::check('create class'))
                                <a class="dropdown-item customModal" href="#" data-size="lg" data-url="{{ route('classes.create') }}" data-title="{{ __('Create Class') }}">
                                    <i class="ti ti-calendar me-2"></i>{{ __('Create Class') }}
                                </a>
                            @endif
                            @if (Gate::check('create membership'))
                                <a class="dropdown-item customModal" href="#" data-size="lg" data-url="{{ route('membership.create') }}" data-title="{{ __('Create Membership Plan') }}">
                                    <i class="ti ti-id me-2"></i>{{ __('Create Membership Plan') }}
                                </a>
                            @endif
                            @if (Gate::check('create contact'))
                                <a class="dropdown-item customModal" href="#" data-size="md" data-url="{{ route('contact.create') }}" data-title="{{ __('Log New Enquiry') }}">
                                    <i class="ti ti-phone me-2"></i>{{ __('Add Enquiry') }}
                                </a>
                            @endif
                            @if (Gate::check('create invoice'))
                                <a class="dropdown-item" href="{{ route('invoices.create') }}">
                                    <i class="ti ti-file-invoice me-2"></i>{{ __('Create Invoice') }}
                                </a>
                            @endif
                            <hr class="my-1" />
                            <a class="dropdown-item" href="{{ route('onboarding.index') }}">
                                <i class="ti ti-list-check me-2"></i>{{ __('Guided Setup Wizard') }}
                            </a>
                        </div>
                    </li>
                @endif
                @if (!in_array(\Auth::user()->type, ['super admin', 'trainee', 'trainer'], true) && Gate::check('manage automation'))
                    <li class="pc-h-item d-none d-lg-inline-flex align-items-center me-2">
                        <a href="{{ route('automation.index') }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                            <i class="ti ti-bolt"></i>
                            <span>{{ __('Automation Studio') }}</span>
                        </a>
                    </li>
                @endif

                @if (\Auth::user()->type == 'super admin' || \Auth::user()->type == 'owner')
                    <li class="dropdown pc-h-item pc-mega-menu" data-bs-toggle="tooltip" data-bs-original-title="{{__('Color Theme')}}" data-bs-placement="bottom">
                        <a href="#" class="pc-head-link head-link-secondary dropdown-toggle arrow-none me-0"
                            data-bs-toggle="offcanvas" data-bs-target="#offcanvas_pc_layout" aria-label="{{__('Color Theme')}}">
                            <i class="ti ti-palette"></i>
                        </a>
                    </li>
                @endif
                <li class="dropdown pc-h-item header-user-profile">
                    <a class="pc-head-link head-link-primary dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown"
                        href="#" role="button" aria-haspopup="false" aria-expanded="false" aria-label="{{ __('Account') }}">
                        {!! userAvatarHtml($users, 'gm-avatar-sm user-avtar') !!}
                        <span class="bg-account-icon">
                            <i class="ti ti-user"></i>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
                        <div class="dropdown-header">
                            @php
                                $hour = (int) now()->format('G');
                                $greeting = $hour < 12 ? __('Good Morning') : ($hour < 17 ? __('Good Afternoon') : __('Good Evening'));
                            @endphp
                            <h5 class="mb-0">
                                {{ $greeting }},
                                <span class="text-white">{{ \Auth::user()->name }}</span>
                            </h5>
                            <p class="text-muted small mb-2 text-capitalize">{{ \Auth::user()->type }}</p>

                            <div class="profile-notification-scroll position-relative"
                                style="max-height: calc(100vh - 280px)">
                                <hr class="my-2" />
                                @if (Gate::check('manage account settings') || Gate::check('manage password settings') || Gate::check('manage general settings'))
                                    <a href="{{ route('setting.index') }}" class="dropdown-item">
                                        <i class="ti ti-settings"></i>
                                        <span>{{ __('Account & Settings') }}</span>
                                    </a>
                                @endif
                                {!! Form::open(['method' => 'DELETE', 'route' => ['setting.account.delete']]) !!}
                                <a href="#" class="dropdown-item common_confirm_dialog" data-actions="Account">
                                    <i class="ti ti-user-x"></i>
                                    <span>{{ __('Delete Account') }}</span>
                                </a>
                                {!! Form::close() !!}
                                @impersonating()
                                <a href="{{ route('impersonate.leave') }}" class="dropdown-item" data-actions="Account">
                                    <i class="ti ti-transfer-out"></i>
                                    <span>{{ __('Leave') }}</span>
                                </a>
                                @endImpersonating
                                <a href="{{ route('logout') }}" class="dropdown-item"  onclick="event.preventDefault(); document.getElementById('frm-logout').submit();">
                                    <i class="ti ti-logout"></i>
                                    <span>{{ __('Logout') }}</span>
                                    <form id="frm-logout" action="{{ route('logout') }}" method="POST" class="d-none">
                                        {{ csrf_field() }}
                                    </form>
                                </a>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</header>
