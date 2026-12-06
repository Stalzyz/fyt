@extends('layouts.app')
@section('page-title', __('Outlets & Branches'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Outlets') }}</li>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-0">
            <div class="card-header">
                <h5 class="mb-0">{{ __('Add Outlet / Branch') }}</h5>
                <p class="text-muted small mb-0">{{ __('Register a gym location to assign coaches, members and classes.') }}</p>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('outlets.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">{{ __('Outlet Name') }} <span class="text-danger">*</span></label>
                        <input name="name" class="form-control" placeholder="e.g. Downtown Flagship" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Address') }}</label>
                        <input name="address" class="form-control" placeholder="Street address">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">{{ __('City') }}</label>
                            <input name="city" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label">{{ __('Country') }}</label>
                            <input name="country" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Phone') }}</label>
                        <input name="phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Operating Hours') }}</label>
                        <input name="operating_hours" class="form-control" placeholder="Mon–Sat: 6 AM – 10 PM">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Outlet Manager (Optional)') }}</label>
                        <select name="manager_id" class="form-select">
                            <option value="">{{ __('Unassigned') }}</option>
                            @foreach ($staff as $sId => $sName)
                                <option value="{{ $sId }}">{{ $sName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">{{ __('Create Outlet') }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-0">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0">{{ __('Configured Outlets') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Isolated to your organisation workspace') }}</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button"
                            class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"
                            data-bs-toggle="modal"
                            data-bs-target="#outletGuideModal">
                        <i class="ti ti-player-play"></i>
                        <span>{{ __('How to Use') }}</span>
                    </button>
                    <x-gymit.status-badge :status="$outlets->count() ? 'active' : 'pending'" :label="$outlets->count() . ' Location(s)'" />
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Outlet') }}</th>
                            <th>{{ __('Location') }}</th>
                            <th>{{ __('Hours') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($outlets as $o)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-white">{{ $o->name }}</div>
                                    <div class="small text-muted">{{ $o->phone ?: '—' }}</div>
                                </td>
                                <td>{{ trim( implode(', ', array_filter([$o->address, $o->city, $o->country])) ) ?: '—' }}</td>
                                <td class="small">{{ $o->operating_hours ?: '—' }}</td>
                                <td><x-gymit.status-badge :status="($o->is_active ?? true) ? 'active' : 'disabled'" /></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('outlets.qr.poster', $o->id) }}" class="btn btn-sm btn-primary me-1" title="{{ __('Common Check-In QR Poster') }}">
                                        <i class="ti ti-qrcode me-1"></i>{{ __('Check-In QR') }}
                                    </a>
                                    <form method="POST" action="{{ route('outlets.qr.toggle', $o->id) }}" class="d-inline me-1">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            {{ ($o->is_active ?? true) ? __('Pause') : __('Enable') }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('outlets.destroy', $o->id) }}" class="d-inline" onsubmit="return confirm('Delete this outlet?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-secondary text-danger">{{ __('Delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-0">
                                    <x-gymit.empty-state
                                        icon="ti-map-pin"
                                        :title="__('Your gym does not have any outlets configured yet')"
                                        :description="__('Add your primary gym location on the left so you can assign coaches, members and classes by branch.')"
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- 9:16 Interactive Motion-Graphics Walkthrough Modal (Silent Visual Guide) --}}
<div class="modal fade" id="outletGuideModal" tabindex="-1" aria-labelledby="outletGuideModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 392px;">
        <div class="modal-content border-0 bg-transparent shadow-none">
            <div class="og-player" id="ogPlayer">
                {{-- 5-Segment Top Progress Bar --}}
                <div class="og-bars" role="tablist" aria-label="Walkthrough scenes">
                    <button type="button" class="og-bar" data-og-jump="0"><span class="og-bar-fill"></span></button>
                    <button type="button" class="og-bar" data-og-jump="1"><span class="og-bar-fill"></span></button>
                    <button type="button" class="og-bar" data-og-jump="2"><span class="og-bar-fill"></span></button>
                    <button type="button" class="og-bar" data-og-jump="3"><span class="og-bar-fill"></span></button>
                    <button type="button" class="og-bar" data-og-jump="4"><span class="og-bar-fill"></span></button>
                </div>

                {{-- Top Controls --}}
                <div class="og-topbar">
                    <span class="og-top-tag" id="outletGuideModalLabel">
                        <i class="ti ti-sparkles"></i> {{ __('Outlets & QR Guide') }}
                    </span>
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" class="og-ctrl-btn" id="ogPlayPause" aria-label="Pause or Play">
                            <i class="ti ti-player-pause" id="ogPlayIcon"></i>
                        </button>
                        <button type="button" class="og-ctrl-btn" id="ogReplay" aria-label="Replay">
                            <i class="ti ti-refresh"></i>
                        </button>
                        <button type="button" class="og-ctrl-btn" data-bs-dismiss="modal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                </div>

                {{-- Scene 1: Hook --}}
                <div class="og-scene active" data-og-scene="0">
                    <div class="og-glow"></div>
                    <div class="og-eyebrow og-anim" style="--d:0.1s">OUTLETS &amp; QR CHECK-IN</div>
                    <h3 class="og-h1 og-anim" style="--d:0.25s">Smart Gym<br><span>QR Check-In</span><br>in 3 Steps</h3>
                    <p class="og-p og-anim" style="--d:0.45s">Turn any reception desk into an instant self-check-in point.</p>
                    <div class="og-pills og-anim" style="--d:0.65s">
                        <span><b>1</b> Create</span>
                        <span><b>2</b> Print</span>
                        <span><b>3</b> Scan</span>
                    </div>
                </div>

                {{-- Scene 2: Step 01 Create Outlet --}}
                <div class="og-scene" data-og-scene="1">
                    <div class="og-badge og-anim" style="--d:0.08s">STEP 01</div>
                    <h4 class="og-h2 og-anim" style="--d:0.2s">Create Your Outlet</h4>
                    <div class="og-card og-anim" style="--d:0.35s">
                        <div class="og-card-title">Add New Outlet</div>
                        <div class="og-field">
                            <label>Outlet Name</label>
                            <div class="og-input og-input-focus">Downtown Flagship</div>
                        </div>
                        <div class="og-field">
                            <label>Address / Area</label>
                            <div class="og-input">Indiranagar, 2nd Floor</div>
                        </div>
                        <div class="og-btn-mock og-press"><i class="ti ti-plus"></i> Create Outlet</div>
                    </div>
                    <div class="og-toast og-anim" style="--d:1.3s">
                        <span class="og-toast-ic"><i class="ti ti-check"></i></span>
                        <div>
                            <div class="og-toast-h">Unique Outlet QR Ready</div>
                            <div class="og-toast-p">Linked to Downtown Flagship</div>
                        </div>
                    </div>
                </div>

                {{-- Scene 3: Step 02 Print QR Poster --}}
                <div class="og-scene" data-og-scene="2">
                    <div class="og-badge og-anim" style="--d:0.08s">STEP 02</div>
                    <h4 class="og-h2 og-anim" style="--d:0.2s">Place QR at Reception</h4>
                    <div class="og-poster og-anim" style="--d:0.35s">
                        <div class="og-poster-tag">BENGRID CHECK-IN</div>
                        <div class="og-poster-h">Scan to Check In</div>
                        <div class="og-qr-box">
                            <svg width="132" height="132" viewBox="0 0 21 21" shape-rendering="crispEdges">
                                <rect width="21" height="21" fill="#ffffff" />
                                <rect x="1" y="1" width="7" height="7" fill="#141517" />
                                <rect x="2" y="2" width="5" height="5" fill="#ffffff" />
                                <rect x="3" y="3" width="3" height="3" fill="var(--gm-primary, #F7AC2B)" />
                                <rect x="13" y="1" width="7" height="7" fill="#141517" />
                                <rect x="14" y="2" width="5" height="5" fill="#ffffff" />
                                <rect x="15" y="3" width="3" height="3" fill="#141517" />
                                <rect x="1" y="13" width="7" height="7" fill="#141517" />
                                <rect x="2" y="14" width="5" height="5" fill="#ffffff" />
                                <rect x="3" y="15" width="3" height="3" fill="#141517" />
                                <rect x="9" y="1" width="2" height="2" fill="#141517" />
                                <rect x="10" y="4" width="2" height="2" fill="#141517" />
                                <rect x="9" y="7" width="3" height="2" fill="#141517" />
                                <rect x="1" y="9" width="2" height="3" fill="#141517" />
                                <rect x="4" y="10" width="3" height="2" fill="#141517" />
                                <rect x="9" y="10" width="3" height="3" fill="var(--gm-primary, #F7AC2B)" />
                                <rect x="13" y="9" width="2" height="3" fill="#141517" />
                                <rect x="16" y="10" width="4" height="2" fill="#141517" />
                                <rect x="9" y="14" width="2" height="2" fill="#141517" />
                                <rect x="12" y="13" width="3" height="2" fill="#141517" />
                                <rect x="16" y="14" width="2" height="3" fill="#141517" />
                                <rect x="9" y="17" width="3" height="3" fill="#141517" />
                                <rect x="14" y="18" width="3" height="2" fill="#141517" />
                                <rect x="18" y="18" width="2" height="2" fill="#141517" />
                            </svg>
                        </div>
                        <div class="og-poster-branch">Downtown Flagship</div>
                    </div>
                    <div class="og-pills og-anim" style="--d:0.75s">
                        <span>Print Poster</span>
                        <span>No Hardware</span>
                    </div>
                </div>

                {{-- Scene 4: Step 03 Scan & Live Check-In --}}
                <div class="og-scene" data-og-scene="3">
                    <div class="og-badge og-anim" style="--d:0.08s">STEP 03</div>
                    <h4 class="og-h2 og-anim" style="--d:0.2s">Scan. Checked In Live.</h4>
                    <div class="og-phone og-anim" style="--d:0.35s">
                        <div class="og-notch"></div>
                        <div class="og-phone-screen">
                            <div class="og-scan-view">
                                <div class="og-reticle">
                                    <div class="og-beam"></div>
                                    <i class="ti ti-qrcode"></i>
                                </div>
                                <div class="og-scan-lbl">Scanning Outlet QR...</div>
                            </div>
                            <div class="og-checked-view">
                                <div class="og-ok-circle"><i class="ti ti-check"></i></div>
                                <div class="og-ok-title">Checked In!</div>
                                <div class="og-ok-name">Ashwin Kumar</div>
                                <div class="og-ok-meta">Downtown Flagship • 6:42 AM</div>
                            </div>
                        </div>
                    </div>
                    <div class="og-metric og-anim" style="--d:1.8s">
                        <div>
                            <div class="og-metric-k">LIVE ATTENDANCE</div>
                            <div class="og-metric-v">Synced to Dashboard</div>
                        </div>
                        <span class="og-metric-pill">+1 Logged</span>
                    </div>
                </div>

                {{-- Scene 5: Outro --}}
                <div class="og-scene" data-og-scene="4">
                    <div class="og-glow"></div>
                    <div class="og-badge og-anim" style="--d:0.1s">READY IN 60 SECONDS</div>
                    <h3 class="og-h1 og-anim" style="--d:0.25s">Start Tracking<br><span>Automatically</span></h3>
                    <p class="og-p og-anim" style="--d:0.45s">Create outlet. Print QR. Track live.</p>
                    <button type="button" class="og-cta og-anim" style="--d:0.65s" data-bs-dismiss="modal">
                        {{ __('Create Outlet Now') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('css-page')
<style>
    .og-player {
        position: relative;
        width: 100%;
        aspect-ratio: 9 / 16;
        max-height: 84vh;
        background: var(--gm-bg, #141517);
        border: 1px solid var(--gm-border, rgba(255,255,255,0.12));
        border-radius: 26px;
        overflow: hidden;
        box-shadow: 0 28px 68px rgba(0, 0, 0, 0.72);
        font-family: -apple-system, BlinkMacSystemFont, "Inter", sans-serif;
    }
    .og-bars {
        position: absolute;
        top: 12px;
        left: 14px;
        right: 14px;
        z-index: 20;
        display: flex;
        gap: 5px;
    }
    .og-bar {
        flex: 1;
        height: 3.5px;
        padding: 0;
        border: 0;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.18);
        overflow: hidden;
        cursor: pointer;
    }
    .og-bar-fill {
        display: block;
        width: 0%;
        height: 100%;
        background: var(--gm-primary, #F7AC2B);
        border-radius: 999px;
    }
    .og-bar.done .og-bar-fill { width: 100%; }
    .og-topbar {
        position: absolute;
        top: 24px;
        left: 14px;
        right: 14px;
        z-index: 20;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .og-top-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 999px;
        background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.1);
        color: #E5E7EB;
        font-size: 11.5px;
        font-weight: 600;
    }
    .og-ctrl-btn {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 1px solid rgba(255,255,255,0.12);
        background: rgba(20, 21, 23, 0.72);
        color: #F8F9FA;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        cursor: pointer;
    }
    .og-scene {
        position: absolute;
        inset: 0;
        padding: 66px 24px 28px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        gap: 14px;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.35s ease;
    }
    .og-scene.active {
        opacity: 1;
        pointer-events: auto;
    }
    .og-glow {
        position: absolute;
        width: 280px;
        height: 280px;
        border-radius: 50%;
        background: radial-gradient(circle, var(--gm-primary-soft, rgba(247,172,43,0.22)) 0%, transparent 70%);
        pointer-events: none;
    }
    .og-anim {
        opacity: 0;
        transform: translateY(14px);
    }
    .og-scene.active .og-anim {
        animation: ogFadeUp 0.45s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
        animation-delay: var(--d, 0s);
    }
    .og-player.paused .og-anim,
    .og-player.paused .og-beam,
    .og-player.paused .og-scan-view,
    .og-player.paused .og-checked-view,
    .og-player.paused .og-press {
        animation-play-state: paused !important;
    }
    @keyframes ogFadeUp {
        to { opacity: 1; transform: translateY(0); }
    }
    .og-eyebrow, .og-badge {
        padding: 5px 12px;
        border-radius: 999px;
        background: var(--gm-primary-soft, rgba(247,172,43,0.14));
        border: 1px solid var(--gm-primary-border, rgba(247,172,43,0.34));
        color: var(--gm-primary, #F7AC2B);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.1em;
    }
    .og-h1 {
        font-size: 32px;
        font-weight: 800;
        line-height: 1.08;
        letter-spacing: -0.03em;
        color: #F8F9FA;
        margin: 0;
    }
    .og-h1 span { color: var(--gm-primary, #F7AC2B); }
    .og-h2 {
        font-size: 24px;
        font-weight: 800;
        letter-spacing: -0.025em;
        color: #F8F9FA;
        margin: 0;
    }
    .og-p {
        font-size: 13.5px;
        color: #A1A7B3;
        margin: 0;
        max-width: 280px;
    }
    .og-pills {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: center;
    }
    .og-pills span {
        padding: 7px 12px;
        border-radius: 10px;
        background: var(--gm-surface, #1E2024);
        border: 1px solid var(--gm-border, rgba(255,255,255,0.1));
        color: #F8F9FA;
        font-size: 12px;
        font-weight: 600;
    }
    .og-pills b { color: var(--gm-primary, #F7AC2B); margin-right: 4px; }
    .og-card {
        width: 100%;
        background: var(--gm-surface, #1E2024);
        border: 1px solid var(--gm-border, rgba(255,255,255,0.1));
        border-radius: 18px;
        padding: 16px;
        text-align: left;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .og-card-title { font-size: 13px; font-weight: 700; color: #F8F9FA; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.07); }
    .og-field label { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: 0.08em; color: #A1A7B3; margin-bottom: 4px; }
    .og-input { padding: 9px 12px; border-radius: 10px; background: var(--gm-surface-elevated, #272A30); border: 1px solid rgba(255,255,255,0.08); color: #F8F9FA; font-size: 13px; font-weight: 600; }
    .og-input-focus { border-color: var(--gm-primary-border, rgba(247,172,43,0.5)); }
    .og-btn-mock { margin-top: 4px; padding: 10px; border-radius: 11px; background: var(--gm-primary, #F7AC2B); color: var(--gm-primary-ink, #141517); font-size: 13px; font-weight: 800; text-align: center; }
    .og-scene.active .og-press { animation: ogPress 0.4s ease 1s both; }
    @keyframes ogPress { 0% { transform: scale(1); } 45% { transform: scale(0.95); } 100% { transform: scale(1); } }
    .og-toast { width: 100%; padding: 11px 13px; border-radius: 14px; background: rgba(34,201,133,0.14); border: 1px solid rgba(34,201,133,0.4); display: flex; align-items: center; gap: 10px; text-align: left; }
    .og-toast-ic { width: 28px; height: 28px; border-radius: 8px; background: #22C985; color: #141517; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; flex-shrink: 0; }
    .og-toast-h { font-size: 12.5px; font-weight: 700; color: #F8F9FA; }
    .og-toast-p { font-size: 11px; color: #A1A7B3; }
    .og-poster { width: 248px; background: #F8F9FA; color: #141517; border-radius: 20px; padding: 18px; display: flex; flex-direction: column; align-items: center; gap: 10px; box-shadow: 0 20px 44px rgba(0,0,0,0.5); }
    .og-poster-tag { padding: 4px 10px; border-radius: 999px; background: #141517; color: var(--gm-primary, #F7AC2B); font-size: 9.5px; font-weight: 800; letter-spacing: 0.1em; }
    .og-poster-h { font-size: 16px; font-weight: 800; }
    .og-qr-box { padding: 10px; border-radius: 14px; background: #fff; border: 1px solid rgba(20,21,23,0.1); }
    .og-poster-branch { font-size: 12px; font-weight: 700; color: #4B5563; }
    .og-phone { width: 242px; background: var(--gm-surface, #1E2024); border: 3px solid #2E323B; border-radius: 28px; padding: 14px; display: flex; flex-direction: column; align-items: center; gap: 10px; }
    .og-notch { width: 58px; height: 9px; border-radius: 999px; background: #141517; }
    .og-phone-screen { position: relative; width: 100%; height: 215px; border-radius: 18px; background: #141517; border: 1px solid rgba(255,255,255,0.08); overflow: hidden; }
    .og-scan-view, .og-checked-view { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 12px; }
    .og-scene.active .og-scan-view { animation: ogHideScan 0.35s ease 1.75s forwards; }
    .og-checked-view { opacity: 0; }
    .og-scene.active .og-checked-view { animation: ogShowCheck 0.45s cubic-bezier(0.2, 0.8, 0.2, 1) 1.85s forwards; }
    @keyframes ogHideScan { to { opacity: 0; transform: scale(0.95); } }
    @keyframes ogShowCheck { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }
    .og-reticle { position: relative; width: 112px; height: 112px; border-radius: 16px; border: 2px solid var(--gm-primary, #F7AC2B); display: flex; align-items: center; justify-content: center; font-size: 62px; color: #F8F9FA; overflow: hidden; }
    .og-beam { position: absolute; left: 8px; right: 8px; top: 8px; height: 3px; border-radius: 999px; background: var(--gm-primary, #F7AC2B); box-shadow: 0 0 12px var(--gm-primary, #F7AC2B); }
    .og-scene.active .og-beam { animation: ogBeam 1.2s ease-in-out infinite alternate; }
    @keyframes ogBeam { from { transform: translateY(0); } to { transform: translateY(90px); } }
    .og-scan-lbl { font-size: 11.5px; color: #A1A7B3; }
    .og-ok-circle { width: 48px; height: 48px; border-radius: 50%; background: rgba(34,201,133,0.16); border: 2px solid #22C985; color: #22C985; display: flex; align-items: center; justify-content: center; font-size: 24px; }
    .og-ok-title { font-size: 18px; font-weight: 800; color: #22C985; }
    .og-ok-name { font-size: 14px; font-weight: 700; color: #F8F9FA; }
    .og-ok-meta { font-size: 11px; color: #A1A7B3; }
    .og-metric { width: 100%; padding: 10px 14px; border-radius: 14px; background: var(--gm-surface, #1E2024); border: 1px solid var(--gm-primary-border, rgba(247,172,43,0.34)); display: flex; align-items: center; justify-content: space-between; text-align: left; }
    .og-metric-k { font-size: 9.5px; font-weight: 700; color: #A1A7B3; letter-spacing: 0.08em; }
    .og-metric-v { font-size: 12px; font-weight: 700; color: #F8F9FA; }
    .og-metric-pill { padding: 5px 10px; border-radius: 9px; background: var(--gm-primary-soft, rgba(247,172,43,0.16)); color: var(--gm-primary, #F7AC2B); font-size: 12px; font-weight: 800; }
    .og-cta { padding: 12px 24px; border-radius: 14px; border: 0; background: var(--gm-primary, #F7AC2B); color: var(--gm-primary-ink, #141517); font-size: 14px; font-weight: 800; cursor: pointer; }
</style>
@endpush

@push('script-page')
<script>
(function () {
    var modalEl = document.getElementById('outletGuideModal');
    var player = document.getElementById('ogPlayer');
    if (!modalEl || !player) return;

    var durations = [4200, 5000, 4600, 5200, 3600];
    var scenes = Array.prototype.slice.call(player.querySelectorAll('.og-scene'));
    var bars = Array.prototype.slice.call(player.querySelectorAll('.og-bar'));
    var playBtn = document.getElementById('ogPlayPause');
    var playIcon = document.getElementById('ogPlayIcon');
    var replayBtn = document.getElementById('ogReplay');

    var idx = 0, elapsed = 0, paused = false, raf = null, lastTs = 0;

    function showScene(nextIdx) {
        idx = nextIdx;
        elapsed = 0;
        scenes.forEach(function (s, i) {
            s.classList.remove('active');
            if (i === idx) {
                void s.offsetWidth;
                s.classList.add('active');
            }
        });
        bars.forEach(function (b, i) {
            b.classList.toggle('done', i < idx);
            var fill = b.querySelector('.og-bar-fill');
            if (fill) fill.style.width = i < idx ? '100%' : '0%';
        });
    }

    function tick(ts) {
        if (!lastTs) lastTs = ts;
        var dt = ts - lastTs;
        lastTs = ts;
        if (!paused) {
            elapsed += dt;
            var pct = Math.min(100, (elapsed / durations[idx]) * 100);
            var fill = bars[idx] && bars[idx].querySelector('.og-bar-fill');
            if (fill) fill.style.width = pct + '%';
            if (elapsed >= durations[idx]) {
                showScene((idx + 1) % scenes.length);
            }
        }
        raf = requestAnimationFrame(tick);
    }

    function start() {
        paused = false;
        player.classList.remove('paused');
        if (playIcon) playIcon.className = 'ti ti-player-pause';
        lastTs = 0;
        showScene(0);
        if (raf) cancelAnimationFrame(raf);
        raf = requestAnimationFrame(tick);
    }

    function stop() {
        if (raf) cancelAnimationFrame(raf);
        raf = null;
    }

    modalEl.addEventListener('shown.bs.modal', start);
    modalEl.addEventListener('hidden.bs.modal', stop);

    if (playBtn) {
        playBtn.addEventListener('click', function () {
            paused = !paused;
            player.classList.toggle('paused', paused);
            if (playIcon) playIcon.className = paused ? 'ti ti-player-play' : 'ti ti-player-pause';
        });
    }
    if (replayBtn) {
        replayBtn.addEventListener('click', start);
    }
    bars.forEach(function (b) {
        b.addEventListener('click', function () {
            showScene(parseInt(b.getAttribute('data-og-jump'), 10) || 0);
        });
    });
})();
</script>
@endpush
@endsection
