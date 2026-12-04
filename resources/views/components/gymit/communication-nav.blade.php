@php
    $isAutomation = request()->is('app/automation*');
    $isWaSettings = request()->is('app/communication/whatsapp/settings*');
    $isWaTemplates = request()->is('app/communication/whatsapp/templates*');
    $isEmailTemplates = request()->is('app/communication/email/templates*');
    $isLogs = request()->is('app/communication/logs*');
@endphp

<aside class="gm-subnav" aria-label="{{ __('Communication & Automation Navigation') }}">
    <div class="gm-subnav__title">{{ __('Communication') }}</div>
    <ul class="gm-subnav__list">
        @if (\Illuminate\Support\Facades\Gate::check('manage automation'))
            <li>
                <a href="{{ route('automation.index') }}" class="gm-subnav__link {{ $isAutomation ? 'is-active' : '' }}">
                    <i class="ti ti-bolt"></i>
                    <span>{{ __('Automation Studio') }}</span>
                </a>
            </li>
        @endif
        @if (\Illuminate\Support\Facades\Gate::check('manage whatsapp'))
            <li>
                <a href="{{ route('communication.whatsapp.settings') }}" class="gm-subnav__link {{ $isWaSettings ? 'is-active' : '' }}">
                    <i class="ti ti-brand-whatsapp"></i>
                    <span>{{ __('WhatsApp Cloud API') }}</span>
                </a>
            </li>
            <li>
                <a href="{{ route('communication.whatsapp.templates') }}" class="gm-subnav__link {{ $isWaTemplates ? 'is-active' : '' }}">
                    <i class="ti ti-template"></i>
                    <span>{{ __('WhatsApp Templates') }}</span>
                </a>
            </li>
        @endif
        @if (\Illuminate\Support\Facades\Gate::check('manage email templates'))
            <li>
                <a href="{{ route('communication.email.templates') }}" class="gm-subnav__link {{ $isEmailTemplates ? 'is-active' : '' }}">
                    <i class="ti ti-mail"></i>
                    <span>{{ __('Email Templates') }}</span>
                </a>
            </li>
        @endif
        @if (\Illuminate\Support\Facades\Gate::check('manage communication'))
            <li>
                <a href="{{ route('communication.logs') }}" class="gm-subnav__link {{ $isLogs ? 'is-active' : '' }}">
                    <i class="ti ti-history"></i>
                    <span>{{ __('Delivery Logs') }}</span>
                </a>
            </li>
        @endif
    </ul>
</aside>
