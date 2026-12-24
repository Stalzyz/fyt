@extends('layouts.app')

@section('page-title')
    {{ __('BENGRID Review Studio') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active"><a href="#">{{ __('BENGRID Review Studio') }}</a></li>
    </ul>
@endsection

@section('content')
    {{-- KPI Summary Row --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card h-100 mb-0">
                <div class="card-body p-3">
                    <div class="text-muted small">{{ __('Review Page Visits') }}</div>
                    <div class="fs-3 fw-bold mt-1">{{ $stats['page_visits'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100 mb-0">
                <div class="card-body p-3">
                    <div class="text-muted small">{{ __('AI Drafts Generated') }}</div>
                    <div class="fs-3 fw-bold mt-1 text-warning">{{ $stats['drafts_generated'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100 mb-0">
                <div class="card-body p-3">
                    <div class="text-muted small">{{ __('Copied to Google') }}</div>
                    <div class="fs-3 fw-bold mt-1 text-success">{{ $stats['copied_to_google'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100 mb-0">
                <div class="card-body p-3">
                    <div class="text-muted small">{{ __('Completed Forms') }}</div>
                    <div class="fs-3 fw-bold mt-1">{{ $stats['total'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Left Column: Public Link + QR Poster + Settings --}}
        <div class="col-12 col-lg-5">
            {{-- Share & QR Poster Card --}}
            <div class="card mb-3">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">{{ __('Public Gym Review Page & QR') }}</h5>
                    <span class="badge {{ $setting->is_enabled ? 'bg-success' : 'bg-secondary' }}">
                        {{ $setting->is_enabled ? __('Live') : __('Paused') }}
                    </span>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        {{ __('Place this QR at reception or share on WhatsApp. Every member gets the same Google Review option (100% Google policy compliant) with optional English/Tamil AI drafting.') }}
                    </p>

                    <div class="input-group mb-3">
                        <input type="text" class="form-control" id="publicReviewUrlInput" value="{{ $publicUrl }}" readonly>
                        <button type="button" class="btn btn-primary" onclick="copyReviewPublicUrl(this)">
                            <i class="ti ti-copy me-1"></i>{{ __('Copy') }}
                        </button>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                            <i class="ti ti-external-link me-1"></i>{{ __('Open Live Page') }}
                        </a>
                        <a href="{{ $waShareUrl }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm">
                            <i class="ti ti-brand-whatsapp me-1"></i>{{ __('Share on WhatsApp') }}
                        </a>
                        <a href="{{ route('gym.reviews.qr') }}" class="btn btn-outline-warning btn-sm">
                            <i class="ti ti-qrcode me-1"></i>{{ __('Download Printable Poster (SVG)') }}
                        </a>
                    </div>

                    <div class="p-2 rounded border mb-3">
                        <div class="small fw-semibold mb-2">{{ __('1-Click WhatsApp Review Request Templates') }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-text="{{ $waShareTextEn }}" onclick="copyTemplateText(this)">
                                <i class="ti ti-copy me-1"></i>{{ __('Copy English Message') }}
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-text="{{ $waShareTextTa }}" onclick="copyTemplateText(this)">
                                <i class="ti ti-copy me-1"></i>{{ __('Copy தமிழ் Message') }}
                            </button>
                        </div>
                    </div>

                    <div class="text-center p-3 rounded border" style="background:#ffffff; display:inline-block;">
                        {!! $qrSvg !!}
                    </div>
                    @if (! $setting->resolvedGoogleReviewUrl())
                        <div class="alert alert-warning mt-3 mb-0 py-2 small">
                            <i class="ti ti-alert-triangle me-1"></i>
                            {{ __('Add your Google Place ID or Google Review URL below so 4–5★ members can post directly to Google.') }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- Settings Form --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Review & Feedback Settings') }}</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('gym.reviews.settings.update') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">{{ __('Review Page Slug') }}</label>
                            <div class="input-group">
                                <span class="input-group-text small">{{ url('/review') }}/</span>
                                <input type="text" name="slug" class="form-control" value="{{ old('slug', $setting->slug) }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Google Review URL (Recommended)') }}</label>
                            <input type="url" name="google_review_url" class="form-control"
                                placeholder="https://g.page/r/YOUR_CODE/review"
                                value="{{ old('google_review_url', $setting->google_review_url) }}">
                            <small class="text-muted">{{ __('Paste your Google Business Profile "Ask for reviews" link — no Google OAuth needed.') }}</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Or Google Place ID (Optional)') }}</label>
                            <input type="text" name="google_place_id" class="form-control"
                                placeholder="ChIJxxxxxxxxxxxxxxxx"
                                value="{{ old('google_place_id', $setting->google_place_id) }}">
                            <small class="text-muted">{{ __('Used automatically if Google Review URL is blank.') }}</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Gym Area & City (For Local SEO)') }}</label>
                            <input type="text" name="gym_location" class="form-control"
                                placeholder="e.g. RS Puram, Coimbatore"
                                value="{{ old('gym_location', $setting->gym_location ?: $setting->displayGymLocation()) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Local SEO Keywords (Comma-Separated)') }}</label>
                            <input type="text" name="seo_keywords" class="form-control"
                                placeholder="e.g. strength training, personal trainer, fat loss, unisex gym"
                                value="{{ old('seo_keywords', $setting->seo_keywords) }}">
                            <small class="text-muted">{{ __('AI weaves 1–2 of these naturally into each unique review draft.') }}</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Page Headline') }}</label>
                            <input type="text" name="headline" class="form-control" value="{{ old('headline', $setting->headline) }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Subheadline') }}</label>
                            <input type="text" name="subheadline" class="form-control" value="{{ old('subheadline', $setting->subheadline) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Default Review Language') }}</label>
                            <select name="default_language" class="form-select">
                                <option value="en" {{ old('default_language', $setting->default_language ?: 'en') === 'en' ? 'selected' : '' }}>English</option>
                                <option value="ta" {{ old('default_language', $setting->default_language ?: 'en') === 'ta' ? 'selected' : '' }}>தமிழ் (Tamil)</option>
                            </select>
                        </div>

                        <hr class="my-3">
                        <h6 class="mb-2">{{ __('Quick Feedback Questions (Up to 3)') }}</h6>
                        @php $qs = $setting->activeQuestions(); @endphp
                        @for ($i = 0; $i < 3; $i++)
                            @php
                                $q = $qs[$i] ?? ['label' => '', 'type' => 'text', 'options' => []];
                                $optsCsv = is_array($q['options'] ?? null) ? implode(', ', $q['options']) : '';
                            @endphp
                            <div class="p-2 rounded border mb-2">
                                <div class="mb-2">
                                    <label class="form-label small mb-1">{{ __('Question') }} {{ $i + 1 }}</label>
                                    <input type="text" name="q_label[]" class="form-control form-control-sm" value="{{ $q['label'] ?? '' }}" placeholder="e.g. What did you like most?">
                                </div>
                                <div class="row g-2">
                                    <div class="col-4">
                                        <select name="q_type[]" class="form-select form-select-sm">
                                            <option value="chips" {{ ($q['type'] ?? '') === 'chips' ? 'selected' : '' }}>{{ __('Quick Chips') }}</option>
                                            <option value="text" {{ ($q['type'] ?? '') === 'text' ? 'selected' : '' }}>{{ __('Short Text') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-8">
                                        <input type="text" name="q_options[]" class="form-control form-control-sm" value="{{ $optsCsv }}" placeholder="Comma-separated options (for chips)">
                                    </div>
                                </div>
                            </div>
                        @endfor

                        <div class="d-flex flex-column gap-2 my-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_enabled" value="1" id="revEnabled" {{ $setting->is_enabled ? 'checked' : '' }}>
                                <label class="form-check-label" for="revEnabled">{{ __('Enable Public Review Page') }}</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="allow_ai_drafts" value="1" id="revAi" {{ $setting->allow_ai_drafts ? 'checked' : '' }}>
                                <label class="form-check-label" for="revAi">{{ __('Offer AI Review Suggestions (Members can also type directly)') }}</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="allow_photo_upload" value="1" id="revPhoto" {{ $setting->allow_photo_upload ? 'checked' : '' }}>
                                <label class="form-check-label" for="revPhoto">{{ __('Allow Member Photo Upload') }}</label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="ti ti-device-floppy me-1"></i>{{ __('Save Review Settings') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Right Column: Smart Feedback & Reviews Inbox --}}
        <div class="col-12 col-lg-7">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0">{{ __('Submitted Questionnaire Activity') }}</h5>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="btn-group btn-group-sm" role="group">
                            <a href="{{ route('gym.reviews.index', ['filter' => 'all']) }}" class="btn {{ $filter === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __('All') }}</a>
                            <a href="{{ route('gym.reviews.index', ['filter' => 'google']) }}" class="btn {{ $filter === 'google' ? 'btn-success' : 'btn-outline-secondary' }}">{{ __('Copied to Google') }}</a>
                            <a href="{{ route('gym.reviews.index', ['filter' => 'manager']) }}" class="btn {{ $filter === 'manager' ? 'btn-warning' : 'btn-outline-secondary' }}">{{ __('Follow-Up Notes') }}</a>
                        </div>
                        @if ($stats['total'] > 0)
                            <form method="POST" action="{{ route('gym.reviews.purge') }}" onsubmit="return confirm('Permanently delete all submitted questionnaire data?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Clear Data') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @forelse ($reviews as $review)
                        <div class="p-3 rounded border mb-3">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-semibold">{{ $review->reviewer_name ?: __('Anonymous Member') }}</span>
                                        <span class="badge {{ $review->rating >= 4 ? 'bg-success' : 'bg-warning text-dark' }}">
                                            {{ $review->rating }} / 5
                                        </span>
                                        @if ($review->copied_to_google_at)
                                            <span class="badge bg-light-success text-success border">{{ __('Copied to Google') }}</span>
                                        @else
                                            <span class="badge bg-light text-body border">{{ __('Draft Saved') }}</span>
                                        @endif
                                        @if ($review->notify_manager)
                                            <span class="badge bg-light-danger text-danger border">{{ __('Follow-Up Note') }}</span>
                                        @endif
                                        @if ($review->ai_generated)
                                            <span class="badge bg-light-warning text-warning border">{{ __('AI Draft') }} ({{ strtoupper($review->language ?: 'en') }})</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted mt-1">
                                        {{ $review->created_at->format('d M Y, h:i A') }}
                                        @if ($review->reviewer_phone) · {{ $review->reviewer_phone }} @endif
                                        @if ($review->reviewer_email) · {{ $review->reviewer_email }} @endif
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('gym.reviews.destroy', $review) }}" onsubmit="return confirm('Delete this entry?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-sm btn-link-danger" title="{{ __('Delete') }}">
                                        <i class="ti ti-trash"></i>
                                    </button>
                                </form>
                            </div>

                            <p class="mb-2">{{ $review->review_text }}</p>

                            @if (! empty($review->answers) && is_array($review->answers))
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    @foreach ($review->answers as $q => $a)
                                        <span class="badge bg-light text-body border small fw-normal">
                                            <strong>{{ $q }}:</strong> {{ $a }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            @if ($review->photo_path)
                                <div class="mb-2">
                                    <a href="{{ asset($review->photo_path) }}" target="_blank" rel="noopener">
                                        <img src="{{ asset($review->photo_path) }}" alt="Member upload" class="rounded border" style="max-height:110px; object-fit:cover;">
                                    </a>
                                </div>
                            @endif

                            @if ($review->notify_manager)
                                <form method="POST" action="{{ route('gym.reviews.status', $review) }}" class="mt-2 pt-2 border-top">
                                    @csrf
                                    <div class="row g-2 align-items-center">
                                        <div class="col-12 col-sm-7">
                                            <input type="text" name="owner_notes" class="form-control form-control-sm"
                                                placeholder="{{ __('Internal resolution note...') }}"
                                                value="{{ $review->owner_notes }}">
                                        </div>
                                        <div class="col-7 col-sm-3">
                                            <select name="status" class="form-select form-select-sm">
                                                <option value="new" {{ $review->status === 'new' ? 'selected' : '' }}>{{ __('New') }}</option>
                                                <option value="reviewed" {{ $review->status === 'reviewed' ? 'selected' : '' }}>{{ __('Reviewed') }}</option>
                                                <option value="resolved" {{ $review->status === 'resolved' ? 'selected' : '' }}>{{ __('Resolved') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-5 col-sm-2">
                                            <button type="submit" class="btn btn-sm btn-outline-primary w-100">{{ __('Save') }}</button>
                                        </div>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="ti ti-stars fs-1 d-block mb-2"></i>
                            <div class="fw-semibold">{{ __('No member reviews yet') }}</div>
                            <div class="small mt-1">{{ __('Share your public review link or print the QR poster for reception to start collecting 5-star Google reviews.') }}</div>
                        </div>
                    @endforelse

                    <div class="mt-3">
                        {{ $reviews->links() }}
                    </div>
                </div>
            </div>

            @if (isset($publicStudioLeads) && $publicStudioLeads->count() > 0)
                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">{{ __('Free Review Studio Prospect Leads (Super Admin)') }}</h5>
                        <span class="badge bg-warning text-dark">{{ $publicStudioLeads->count() }}</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Gym Name') }}</th>
                                        <th>{{ __('Contact') }}</th>
                                        <th>{{ __('Visits / Drafts') }}</th>
                                        <th>{{ __('Link') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($publicStudioLeads as $lead)
                                        <tr>
                                            <td class="fw-semibold">{{ $lead->gym_name ?: $lead->slug }}</td>
                                            <td class="small">{{ $lead->owner_email ?: ($lead->owner_phone ?: '—') }}</td>
                                            <td class="small">{{ $lead->page_visits }} / {{ $lead->drafts_generated }}</td>
                                            <td>
                                                <a href="{{ route('gym.review.public.show', ['slug' => $lead->slug]) }}" target="_blank" rel="noopener" class="small">
                                                    /review/{{ $lead->slug }}
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('script-page')
<script>
function copyReviewPublicUrl(btn) {
    const input = document.getElementById('publicReviewUrlInput');
    if (!input) return;
    navigator.clipboard.writeText(input.value).then(() => {
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="ti ti-check me-1"></i>Copied';
        setTimeout(() => { btn.innerHTML = orig; }, 1800);
    });
}
function copyTemplateText(btn) {
    const txt = btn.getAttribute('data-copy-text') || '';
    if (!txt) return;
    navigator.clipboard.writeText(txt).then(() => {
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="ti ti-check me-1"></i>Copied';
        setTimeout(() => { btn.innerHTML = orig; }, 1800);
    });
}
</script>
@endpush
