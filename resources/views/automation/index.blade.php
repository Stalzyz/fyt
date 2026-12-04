@extends('layouts.app')
@section('page-title', __('Automation Studio'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Automation Studio') }}</li>
@endsection

@push('css-page')
    <link href="{{ asset('assets/css/gymit-workflow.css') }}?v={{ @filemtime(public_path('assets/css/gymit-workflow.css')) }}" rel="stylesheet">
@endpush

@push('script-page')
    <script src="{{ asset('assets/js/gymit-workflow.js') }}?v={{ @filemtime(public_path('assets/js/gymit-workflow.js')) }}"></script>
@endpush

@section('content')
@php
    $studioConfig = [
        'events' => $events ?? [],
        'whatsappAccounts' => $whatsappAccounts ?? [],
        'whatsappTemplates' => $whatsappTemplates ?? [],
        'emailTemplates' => $emailTemplates ?? [],
        'definitions' => $workflowDefinitions ?? [],
        'routes' => [
            'store' => route('automation.store'),
            'update' => url('/app/automation/__ID__'),
            'publish' => url('/app/automation/__ID__/publish'),
            'test' => url('/app/automation/__ID__/test'),
            'executions' => url('/app/automation/__ID__/executions'),
        ],
    ];
@endphp

<div id="gmWorkflowStudioRoot" data-config="{{ json_encode($studioConfig) }}">
    {{-- Top Workspace Switcher + Contextual Module Shortcuts --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div class="gm-studio-tabs" role="tablist" aria-label="{{ __('Automation Views') }}">
            <button type="button" class="gm-studio-tab is-active" data-studio-tab="overview">
                <i class="ti ti-list-details"></i> {{ __('Workflows') }}
            </button>
            <button type="button" class="gm-studio-tab" data-studio-tab="studio">
                <i class="ti ti-hierarchy-2"></i> {{ __('Visual Builder') }}
            </button>
            <button type="button" class="gm-studio-tab" data-studio-tab="executions">
                <i class="ti ti-activity"></i> {{ __('Execution Monitor') }}
            </button>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a class="btn btn-sm btn-secondary" href="{{ route('communication.whatsapp.templates') }}">
                <i class="ti ti-brand-whatsapp me-1"></i>{{ __('WhatsApp Templates') }}
            </a>
            <a class="btn btn-sm btn-secondary" href="{{ route('communication.email.templates') }}">
                <i class="ti ti-mail me-1"></i>{{ __('Email Templates') }}
            </a>
            <a class="btn btn-sm btn-secondary" href="{{ route('communication.logs') }}">
                <i class="ti ti-history me-1"></i>{{ __('Logs') }}
            </a>
            <button type="button" class="btn btn-sm btn-primary" data-open-new-workflow>
                <i class="ti ti-plus me-1"></i>{{ __('New Workflow') }}
            </button>
        </div>
    </div>

    {{-- =====================================================================
         TAB 1: WORKFLOWS OVERVIEW
         ===================================================================== --}}
    <div class="gm-studio-pane is-active" data-studio-pane="overview">
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-2">
                <x-gymit.stat-card :label="__('Total Workflows')" :value="$stats['total']" icon="ti-bolt" tone="primary" />
            </div>
            <div class="col-6 col-lg-2">
                <x-gymit.stat-card :label="__('Active')" :value="$stats['active']" icon="ti-player-play" tone="success" />
            </div>
            <div class="col-6 col-lg-2">
                <x-gymit.stat-card :label="__('Paused')" :value="$stats['paused']" icon="ti-player-pause" tone="warning" />
            </div>
            <div class="col-6 col-lg-2">
                <x-gymit.stat-card :label="__('Executions')" :value="$stats['executions']" icon="ti-activity" tone="info" />
            </div>
            <div class="col-6 col-lg-2">
                <x-gymit.stat-card :label="__('Sent')" :value="$stats['sent']" icon="ti-send" tone="success" />
            </div>
            <div class="col-6 col-lg-2">
                <x-gymit.stat-card :label="__('Failed')" :value="$stats['failed']" icon="ti-alert-triangle" tone="error" />
            </div>
        </div>

        <div class="card mb-0">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="mb-0">{{ __('Automation Workflows') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Event-driven WhatsApp & Email workflows configured for this organisation') }}</p>
                </div>
                <button type="button" class="btn btn-sm btn-primary" data-open-new-workflow>
                    <i class="ti ti-plus me-1"></i>{{ __('Create in Studio') }}
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Workflow Name') }}</th>
                            <th>{{ __('Channel') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Runs (Total / OK / Fail)') }}</th>
                            <th>{{ __('Last Executed') }}</th>
                            <th class="text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($workflows as $w)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-white">{{ $w->name }}</div>
                                    @if ($w->description)
                                        <div class="small text-muted">{{ $w->description }}</div>
                                    @endif
                                </td>
                                <td><x-gymit.status-badge :status="$w->channel" /></td>
                                <td><x-gymit.status-badge :status="$w->status" /></td>
                                <td style="font-family: var(--gm-font-mono); font-size: 12.5px;">
                                    {{ $w->total_executions }} / {{ $w->successful_executions }} / {{ $w->failed_executions }}
                                </td>
                                <td class="small">{{ optional($w->last_executed_at)->toDateTimeString() ?: '—' }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            data-edit-workflow="{{ json_encode(['id' => $w->id, 'name' => $w->name, 'channel' => $w->channel, 'status' => $w->status]) }}">
                                            {{ __('Open Studio') }}
                                        </button>
                                        <button type="button" class="btn btn-sm btn-secondary" data-view-executions="{{ $w->id }}">
                                            {{ __('Runs') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-0">
                                    <x-gymit.empty-state
                                        icon="ti-hierarchy-2"
                                        :title="__('No automation workflows yet')"
                                        :description="__('Launch the Visual Workflow Builder to connect real GYMIT triggers with WhatsApp templates, emails, delays and conditions.')"
                                    >
                                        <button type="button" class="btn btn-primary btn-sm" data-open-new-workflow>
                                            {{ __('Launch Visual Builder') }}
                                        </button>
                                    </x-gymit.empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($workflows->hasPages())
                <div class="card-footer">{{ $workflows->links() }}</div>
            @endif
        </div>
    </div>

    {{-- =====================================================================
         TAB 2: 4-PART VISUAL WORKFLOW BUILDER STUDIO
         ===================================================================== --}}
    <div class="gm-studio-pane" data-studio-pane="studio">
        <div class="gm-wf-studio">
            {{-- A. Fixed Top Toolbar --}}
            <div class="gm-wf-toolbar">
                <div class="gm-wf-toolbar__left">
                    <input type="text" id="gmWfName" class="gm-wf-name-input" value="Membership Renewal Reminder" aria-label="{{ __('Workflow name') }}">
                    <select id="gmWfChannel" class="gm-wf-channel-select" aria-label="{{ __('Channel') }}">
                        <option value="whatsapp">WhatsApp</option>
                        <option value="email">Email</option>
                        <option value="email_whatsapp">Email + WhatsApp</option>
                    </select>
                    <span class="gm-badge" id="gmWfStatusBadge">Draft</span>
                    <span class="gm-wf-unsaved" id="gmWfUnsaved">
                        <span class="gm-wf-unsaved__dot"></span>
                        <span id="gmWfUnsavedText">Saved</span>
                    </span>
                </div>

                <div class="gm-wf-toolbar__center">
                    <div class="gm-wf-tool-group" role="group" aria-label="{{ __('History') }}">
                        <button type="button" class="gm-wf-icon-btn" id="gmWfUndoBtn" title="{{ __('Undo') }}" disabled><i class="ti ti-arrow-back-up"></i></button>
                        <button type="button" class="gm-wf-icon-btn" id="gmWfRedoBtn" title="{{ __('Redo') }}" disabled><i class="ti ti-arrow-forward-up"></i></button>
                    </div>
                    <div class="gm-wf-tool-group" role="group" aria-label="{{ __('Zoom') }}">
                        <button type="button" class="gm-wf-icon-btn" id="gmWfZoomOut" title="{{ __('Zoom out') }}"><i class="ti ti-minus"></i></button>
                        <span class="gm-wf-zoom-readout" id="gmWfZoomReadout">100%</span>
                        <button type="button" class="gm-wf-icon-btn" id="gmWfZoomIn" title="{{ __('Zoom in') }}"><i class="ti ti-plus"></i></button>
                        <button type="button" class="gm-wf-icon-btn" id="gmWfZoomReset" title="{{ __('Reset view') }}"><i class="ti ti-focus-centered"></i></button>
                    </div>
                </div>

                <div class="gm-wf-toolbar__right">
                    <button type="button" class="btn btn-sm btn-secondary" id="gmWfTestBtn" disabled>
                        <i class="ti ti-player-play me-1"></i>{{ __('Test') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary" id="gmWfSaveBtn">
                        <i class="ti ti-device-floppy me-1"></i>{{ __('Save Draft') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-primary" id="gmWfPublishBtn">
                        <i class="ti ti-rocket me-1"></i>{{ __('Publish') }}
                    </button>
                </div>
            </div>

            {{-- Status Feedback Banner --}}
            <div class="gm-wf-banner" id="gmWfBanner" role="status" aria-live="polite">
                <span id="gmWfBannerText"></span>
                <button type="button" class="btn-close btn-close-sm" id="gmWfBannerClose" aria-label="{{ __('Dismiss') }}"></button>
            </div>

            {{-- 3-Column Studio Body --}}
            <div class="gm-wf-body">
                {{-- B. Left Component Library --}}
                <aside class="gm-wf-library" aria-label="{{ __('Workflow Node Library') }}">
                    <div class="gm-wf-library__head">
                        <div class="gm-wf-search-wrap">
                            <i class="ti ti-search"></i>
                            <input type="search" id="gmWfLibrarySearch" class="gm-wf-search" placeholder="{{ __('Search blocks...') }}">
                        </div>
                    </div>
                    <div class="gm-wf-library__scroll">
                        {{-- Triggers --}}
                        <div class="gm-wf-cat">
                            <button type="button" class="gm-wf-cat__toggle"><span>Triggers</span><i class="ti ti-chevron-down"></i></button>
                            <div class="gm-wf-cat__items">
                                <div class="gm-wf-block" draggable="true" data-node-type="trigger" data-preset-event="member_registered">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--trigger"><i class="ti ti-user-plus"></i></span>
                                    <div><div class="gm-wf-block__name">Member Registered</div><div class="gm-wf-block__desc">New member onboarding</div></div>
                                </div>
                                <div class="gm-wf-block" draggable="true" data-node-type="trigger" data-preset-event="membership_expires_in_x_days">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--trigger"><i class="ti ti-calendar-due"></i></span>
                                    <div><div class="gm-wf-block__name">Membership Expiring</div><div class="gm-wf-block__desc">Before plan expiry</div></div>
                                </div>
                                <div class="gm-wf-block" draggable="true" data-node-type="trigger" data-preset-event="payment_received">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--trigger"><i class="ti ti-receipt"></i></span>
                                    <div><div class="gm-wf-block__name">Payment Received</div><div class="gm-wf-block__desc">Invoice collection recorded</div></div>
                                </div>
                                <div class="gm-wf-block" draggable="true" data-node-type="trigger" data-preset-event="member_has_not_visited_for_x_days">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--trigger"><i class="ti ti-user-off"></i></span>
                                    <div><div class="gm-wf-block__name">Member Inactive</div><div class="gm-wf-block__desc">No recent check-ins</div></div>
                                </div>
                                <div class="gm-wf-block" draggable="true" data-node-type="trigger" data-preset-event="class_booked">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--trigger"><i class="ti ti-calendar-event"></i></span>
                                    <div><div class="gm-wf-block__name">Class Booked</div><div class="gm-wf-block__desc">Session reservation confirmed</div></div>
                                </div>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="gm-wf-cat">
                            <button type="button" class="gm-wf-cat__toggle"><span>Actions</span><i class="ti ti-chevron-down"></i></button>
                            <div class="gm-wf-cat__items">
                                <div class="gm-wf-block" draggable="true" data-node-type="whatsapp_message">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--action"><i class="ti ti-brand-whatsapp"></i></span>
                                    <div><div class="gm-wf-block__name">Send WhatsApp Message</div><div class="gm-wf-block__desc">Approved Meta template</div></div>
                                </div>
                                <div class="gm-wf-block" draggable="true" data-node-type="email_message">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--action"><i class="ti ti-mail"></i></span>
                                    <div><div class="gm-wf-block__name">Send Email</div><div class="gm-wf-block__desc">Active branded template</div></div>
                                </div>
                                <div class="gm-wf-block" draggable="true" data-node-type="create_task">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--action"><i class="ti ti-checklist"></i></span>
                                    <div><div class="gm-wf-block__name">Create Task</div><div class="gm-wf-block__desc">Assign staff action item</div></div>
                                </div>
                                <div class="gm-wf-block" draggable="true" data-node-type="assign_followup">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--action"><i class="ti ti-phone-call"></i></span>
                                    <div><div class="gm-wf-block__name">Assign Follow-up</div><div class="gm-wf-block__desc">Route to team member</div></div>
                                </div>
                                <div class="gm-wf-block" draggable="true" data-node-type="update_member">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--action"><i class="ti ti-user-edit"></i></span>
                                    <div><div class="gm-wf-block__name">Update Member</div><div class="gm-wf-block__desc">Modify profile metadata</div></div>
                                </div>
                            </div>
                        </div>

                        {{-- Logic --}}
                        <div class="gm-wf-cat">
                            <button type="button" class="gm-wf-cat__toggle"><span>Logic</span><i class="ti ti-chevron-down"></i></button>
                            <div class="gm-wf-cat__items">
                                <div class="gm-wf-block" draggable="true" data-node-type="condition">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--logic"><i class="ti ti-git-branch"></i></span>
                                    <div><div class="gm-wf-block__name">If / Else Condition</div><div class="gm-wf-block__desc">Branch by field rule</div></div>
                                </div>
                                <div class="gm-wf-block" draggable="true" data-node-type="delay">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--logic"><i class="ti ti-clock"></i></span>
                                    <div><div class="gm-wf-block__name">Wait / Delay</div><div class="gm-wf-block__desc">Pause minutes, hours or days</div></div>
                                </div>
                                <div class="gm-wf-block" draggable="true" data-node-type="wait_for_event">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--logic"><i class="ti ti-hourglass"></i></span>
                                    <div><div class="gm-wf-block__name">Wait for Event</div><div class="gm-wf-block__desc">Pause until gym event fires</div></div>
                                </div>
                                <div class="gm-wf-block" draggable="true" data-node-type="end">
                                    <span class="gm-wf-block__icon gm-wf-block__icon--control"><i class="ti ti-flag-check"></i></span>
                                    <div><div class="gm-wf-block__name">End Workflow</div><div class="gm-wf-block__desc">Complete execution path</div></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>

                {{-- C. Central Workflow Canvas --}}
                <div class="gm-wf-canvas-wrap" id="gmWfCanvasWrap">
                    <div class="gm-wf-canvas-hint">
                        Drag blocks from left &middot; Click bottom port &rarr; top port to connect &middot; Click line to disconnect
                    </div>
                    <div class="gm-wf-viewport" id="gmWfViewport">
                        <svg class="gm-wf-edges-svg" id="gmWfEdgesSvg"></svg>
                        <div class="gm-wf-nodes-layer" id="gmWfNodesLayer"></div>
                    </div>
                    <div class="gm-wf-minimap" aria-hidden="true">
                        <div class="gm-wf-minimap__title">Mini-Map</div>
                        <svg id="gmWfMinimapSvg" width="140" height="72" viewBox="0 0 140 72"></svg>
                    </div>
                </div>

                {{-- D. Right Contextual Configuration Inspector --}}
                <aside class="gm-wf-inspector" aria-label="{{ __('Node Configuration Inspector') }}">
                    <div class="gm-wf-inspector__head">
                        <strong id="gmWfInspectorTitle" style="font-size: 13.5px;">Inspector</strong>
                        <span class="gm-badge" style="font-size: 10px;">Contextual</span>
                    </div>
                    <div class="gm-wf-inspector__body" id="gmWfInspectorBody"></div>
                </aside>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         TAB 3: WORKFLOW EXECUTION MONITOR
         ===================================================================== --}}
    <div class="gm-studio-pane" data-studio-pane="executions">
        <div class="card mb-0">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="mb-0">{{ __('Workflow Execution History') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Live execution runs, node step results and delivery status') }}</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <select id="gmExecWorkflowSelect" class="form-select form-select-sm" style="min-width: 240px;">
                        <option value="">{{ __('Select workflow...') }}</option>
                        @foreach ($workflows as $w)
                            <option value="{{ $w->id }}">{{ $w->name }} ({{ $w->status }})</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-sm btn-secondary" id="gmExecRefreshBtn">
                        <i class="ti ti-refresh"></i>
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Execution ID & Event') }}</th>
                            <th>{{ __('Channel') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Steps') }}</th>
                            <th>{{ __('Started At') }}</th>
                        </tr>
                    </thead>
                    <tbody id="gmExecTableBody">
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">{{ __('Select a workflow above to inspect execution runs.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
