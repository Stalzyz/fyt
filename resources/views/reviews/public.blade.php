<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $gymName }} — BENGRID Review Studio</title>
    <meta name="description" content="Share your genuine workout experience at {{ $gymName }} with BENGRID Review Studio.">
    <link rel="icon" type="image/png" href="{{ asset('assets/images/brand/bengrid-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/brand/bengrid-favicon.png') }}">
    @php $ogImg = asset('assets/images/brand/review-studio-og.jpg'); @endphp
    <meta property="og:title" content="{{ $gymName }} — Share Your Experience">
    <meta property="og:description" content="Answer 3 quick questions, draft your review in English or Tamil, and post on Google in seconds.">
    <meta property="og:image" content="{{ $ogImg }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ $ogImg }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: {{ $primaryColor ?: '#F7AC2B' }};
            --bg: #111215;
            --card: #1a1c20;
            --card-soft: #22252b;
            --border: rgba(255, 255, 255, 0.09);
            --text: #f5f6f8;
            --muted: #9aa0aa;
            --success: #22c55e;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh;
            background: radial-gradient(circle at top center, rgba(247, 172, 43, 0.12), transparent 46%), var(--bg);
            color: var(--text); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            padding: 20px 14px 48px; -webkit-font-smoothing: antialiased;
        }
        .wrap { max-width: 540px; margin: 0 auto; }
        .brand-head { text-align: center; margin-bottom: 18px; }
        .brand-logo { max-height: 44px; max-width: 180px; object-fit: contain; margin-bottom: 10px; }
        .brand-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 12px; border-radius: 999px;
            background: rgba(255,255,255,0.06); border: 1px solid var(--border);
            font-size: 12px; font-weight: 600; color: var(--accent); margin-bottom: 10px;
        }
        h1 { font-size: 24px; line-height: 1.25; margin: 0 0 8px; font-weight: 800; letter-spacing: -0.02em; }
        .sub { color: var(--muted); font-size: 14px; margin: 0; line-height: 1.5; }
        .card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: 20px; padding: 20px; margin-bottom: 14px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }
        .section-label {
            font-size: 12px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.06em; color: var(--muted); margin-bottom: 10px; display: block;
        }
        .q-block { margin-bottom: 16px; }
        .q-block:last-child { margin-bottom: 0; }
        .q-title { font-size: 14px; font-weight: 600; margin-bottom: 9px; color: var(--text); }
        .chips, .pill-row { display: flex; flex-wrap: wrap; gap: 8px; }
        .chip, .pill-btn {
            border: 1px solid var(--border); background: var(--card-soft); color: var(--text);
            padding: 7px 12px; border-radius: 999px; font-size: 13px; font-weight: 500;
            cursor: pointer; transition: all 0.15s ease;
        }
        .chip.selected, .pill-btn.active {
            background: rgba(247, 172, 43, 0.16); border-color: var(--accent); color: var(--accent); font-weight: 600;
        }
        input[type="text"], input[type="tel"], textarea {
            width: 100%; background: var(--card-soft); border: 1px solid var(--border);
            color: var(--text); border-radius: 12px; padding: 11px 13px;
            font-family: inherit; font-size: 14px; outline: none; transition: border-color 0.15s ease;
        }
        input:focus, textarea:focus { border-color: var(--accent); }
        textarea { min-height: 116px; resize: vertical; line-height: 1.5; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        @media (max-width: 460px) { .grid-2 { grid-template-columns: 1fr; } }
        .ai-controls {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 10px; margin-bottom: 12px;
        }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            border: none; border-radius: 12px; padding: 12px 18px;
            font-family: inherit; font-size: 14px; font-weight: 700; cursor: pointer;
            transition: opacity 0.15s ease, transform 0.1s ease; text-decoration: none;
        }
        .btn:active { transform: scale(0.98); }
        .btn-primary { background: var(--accent); color: #111215; width: 100%; font-size: 15px; padding: 14px; }
        .btn-ai {
            background: rgba(247, 172, 43, 0.14); color: var(--accent);
            border: 1px solid rgba(247, 172, 43, 0.45); padding: 9px 14px; font-size: 13px; width: 100%;
        }
        .drafts-wrap { display: flex; flex-direction: column; gap: 8px; margin: 12px 0; }
        .draft-card {
            text-align: left; background: var(--card-soft); border: 1px solid var(--border);
            color: var(--text); border-radius: 12px; padding: 11px 13px;
            font-size: 13px; line-height: 1.45; cursor: pointer; transition: border-color 0.15s ease;
        }
        .draft-card:hover, .draft-card.picked { border-color: var(--accent); background: rgba(247, 172, 43, 0.08); }
        .photo-drop {
            display: flex; align-items: center; gap: 12px; padding: 12px;
            border: 1px dashed var(--border); border-radius: 12px; cursor: pointer;
            background: var(--card-soft);
        }
        .photo-preview { width: 56px; height: 56px; border-radius: 10px; object-fit: cover; display: none; }
        .check-row {
            display: flex; align-items: flex-start; gap: 9px; margin-top: 12px;
            font-size: 13px; color: var(--muted); cursor: pointer;
        }
        .err-msg { color: #f87171; font-size: 13px; margin-top: 8px; display: none; }
        .result-card { display: none; text-align: center; padding: 28px 20px; }
        .result-icon {
            width: 58px; height: 58px; border-radius: 999px; margin: 0 auto 14px;
            display: flex; align-items: center; justify-content: center;
            background: rgba(34,197,94,0.14); color: var(--success);
        }
        .result-review-box {
            background: var(--card-soft); border: 1px solid var(--border);
            border-radius: 14px; padding: 14px; text-align: left;
            font-size: 14px; line-height: 1.5; margin: 16px 0; color: var(--text);
        }
        .policy-note {
            font-size: 11.5px; color: var(--muted); line-height: 1.5;
            text-align: center; margin-top: 14px;
        }
        .foot-brand {
            text-align: center; margin-top: 20px; font-size: 12px; color: var(--muted);
        }
        .foot-brand a { color: var(--accent); text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="brand-head">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $gymName }}" class="brand-logo">
            @endif
            <div><span class="brand-badge">{{ $gymName }}</span></div>
            <h1>{{ $setting->headline }}</h1>
            @if ($setting->subheadline)
                <p class="sub">{{ $setting->subheadline }}</p>
            @endif
        </div>

        <form id="gymReviewForm" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="ai_generated" id="aiGeneratedInput" value="0">
            <input type="hidden" name="language" id="langInput" value="{{ $setting->default_language ?: 'en' }}">
            <input type="hidden" name="tone" id="toneInput" value="natural">

            {{-- Step 1: Quick Questions --}}
            @if (count($questions) > 0)
                <div class="card">
                    <span class="section-label">1. Quick Highlights</span>
                    @foreach ($questions as $idx => $q)
                        @php $qLabel = preg_replace('/\s*\(optional\)/i', '', (string) ($q['label'] ?? ('Question ' . ($idx + 1)))); @endphp
                        <div class="q-block">
                            <div class="q-title">{{ $qLabel }}</div>
                            @if (($q['type'] ?? 'text') === 'chips' && ! empty($q['options']))
                                <div class="chips">
                                    @foreach ($q['options'] as $opt)
                                        <button type="button" class="chip" data-chip-group="q{{ $idx }}" data-val="{{ $opt }}">{{ $opt }}</button>
                                    @endforeach
                                </div>
                                <input type="hidden" name="answers[{{ $qLabel }}]" id="ans_q{{ $idx }}" value="">
                            @else
                                <input type="text" name="answers[{{ $qLabel }}]" placeholder="Type your answer">
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Step 2: Write Directly OR Generate Editable Drafts --}}
            <div class="card">
                <span class="section-label">2. Draft or Write Your Own Review</span>

                @if ($setting->allow_ai_drafts)
                    <div class="ai-controls">
                        <div class="pill-row" aria-label="Language">
                            <button type="button" class="pill-btn {{ ($setting->default_language ?: 'en') === 'en' ? 'active' : '' }}" data-lang="en">English</button>
                            <button type="button" class="pill-btn {{ ($setting->default_language ?: 'en') === 'ta' ? 'active' : '' }}" data-lang="ta">தமிழ் (Tamil)</button>
                        </div>
                        <div class="pill-row" aria-label="Tone">
                            <button type="button" class="pill-btn active" data-tone="natural">Natural</button>
                            <button type="button" class="pill-btn" data-tone="warm">Warm</button>
                            <button type="button" class="pill-btn" data-tone="concise">Short</button>
                        </div>
                    </div>

                    <button type="button" class="btn btn-ai" id="btnAiSuggest" style="margin-bottom:12px;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                        </svg>
                        <span>Generate Review Drafts From My Answers</span>
                    </button>

                    <div id="aiDraftsContainer" class="drafts-wrap" style="display:none;"></div>
                @endif

                <textarea name="review_text" id="reviewText" required placeholder="Write your review directly here, or tap a suggested draft above and edit it in your own words..."></textarea>

                @if ($setting->allow_photo_upload)
                    <div style="margin-top:14px;">
                        <span class="section-label">Add a Photo</span>
                        <label class="photo-drop" for="photoInput">
                            <img id="photoPreview" class="photo-preview" alt="Preview">
                            <svg id="photoIcon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="color:var(--accent); flex-shrink:0;">
                                <rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="12" cy="12" r="3.2"/>
                            </svg>
                            <div>
                                <div style="font-size:13px; font-weight:600;" id="photoLabel">Upload photo (JPG, PNG, WebP)</div>
                                <div style="font-size:12px; color:var(--muted);">Max 4 MB</div>
                            </div>
                        </label>
                        <input type="file" name="photo" id="photoInput" accept="image/jpeg,image/png,image/webp" style="display:none;">
                    </div>
                @endif

                <div style="margin-top:14px;">
                    <span class="section-label">Your Details</span>
                    <div class="grid-2">
                        <input type="text" name="reviewer_name" id="reviewerName" placeholder="Your Name">
                        <input type="tel" name="reviewer_phone" placeholder="Phone">
                    </div>
                </div>

                @if ($setting->parent_id)
                    <label class="check-row">
                        <input type="checkbox" name="notify_manager" value="1" style="margin-top:2px;">
                        <span>Also notify the gym manager if I'd like a follow-up</span>
                    </label>
                @endif

                <div class="err-msg" id="formErr"></div>

                <div style="margin-top:16px;">
                    <button type="submit" class="btn btn-primary" id="submitBtn">Save &amp; Continue to Google</button>
                </div>

                <p class="policy-note">
                    AI only polishes your own answers — edit freely so it reflects your genuine experience. You can select your star rating directly on Google.
                </p>
            </div>
        </form>

        {{-- Google Review Handoff Card --}}
        <div class="card result-card" id="googleResultCard">
            <div class="result-icon">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>
            <h2 style="margin:0 0 6px; font-size:20px;">Your Review Draft Is Ready</h2>
            <p class="sub">Copy your words below, select your star rating on Google, and paste your review.</p>
            <div class="result-review-box" id="finalReviewPreview"></div>
            <a href="#" target="_blank" rel="noopener" class="btn btn-primary" id="copyAndGoogleBtn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                </svg>
                <span id="copyAndGoogleLabel">Copy Review &amp; Continue to Google</span>
            </a>
            <p class="sub" id="copyStatusNote" style="margin-top:10px; color:var(--success); min-height:18px;"></p>
        </div>

        <div class="foot-brand">
            Powered by <a href="{{ route('review.studio.index') }}">BENGRID Review Studio</a> · <a href="{{ url('/') }}">Gym Management Software</a>
        </div>
    </div>

    <script>
    (function() {
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const draftsUrl = @json(route('gym.review.public.drafts', ['slug' => $setting->slug]));
        const submitUrl = @json(route('gym.review.public.submit', ['slug' => $setting->slug]));
        const fallbackGoogleUrl = @json($googleReviewUrl);

        const langInput = document.getElementById('langInput');
        const toneInput = document.getElementById('toneInput');

        document.querySelectorAll('[data-lang]').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-lang]').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                langInput.value = btn.dataset.lang;
            });
        });

        document.querySelectorAll('[data-tone]').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-tone]').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                toneInput.value = btn.dataset.tone;
            });
        });

        document.querySelectorAll('.chip').forEach(chip => {
            chip.addEventListener('click', () => {
                chip.classList.toggle('selected');
                const grp = chip.dataset.chipGroup;
                const chosen = Array.from(document.querySelectorAll(`.chip[data-chip-group="${grp}"].selected`))
                    .map(el => el.dataset.val);
                const hidden = document.getElementById('ans_' + grp);
                if (hidden) hidden.value = chosen.join(', ');
            });
        });

        const photoInput = document.getElementById('photoInput');
        if (photoInput) {
            photoInput.addEventListener('change', () => {
                const file = photoInput.files[0];
                if (!file) return;
                const prev = document.getElementById('photoPreview');
                prev.src = URL.createObjectURL(file);
                prev.style.display = 'block';
                document.getElementById('photoIcon').style.display = 'none';
                document.getElementById('photoLabel').textContent = file.name;
            });
        }

        function collectAnswers() {
            const out = {};
            document.querySelectorAll('[name^="answers["]').forEach(el => {
                const m = el.name.match(/^answers\[(.+)\]$/);
                if (m && el.value.trim() !== '') out[m[1]] = el.value.trim();
            });
            return out;
        }

        const btnAi = document.getElementById('btnAiSuggest');
        const draftsBox = document.getElementById('aiDraftsContainer');
        const reviewText = document.getElementById('reviewText');
        const aiGenInput = document.getElementById('aiGeneratedInput');

        function safeCopyText(text) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).catch(() => legacyCopy(text));
                return true;
            }
            return legacyCopy(text);
        }

        function legacyCopy(text) {
            try {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.focus();
                ta.select();
                ta.setSelectionRange(0, text.length);
                document.execCommand('copy');
                document.body.removeChild(ta);
                return true;
            } catch (_) {
                return false;
            }
        }

        if (btnAi) {
            btnAi.addEventListener('click', async () => {
                const origHtml = btnAi.innerHTML;
                btnAi.disabled = true;
                btnAi.innerHTML = '<span>Drafting from your answers...</span>';
                try {
                    const res = await fetch(draftsUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({
                            answers: collectAnswers(),
                            reviewer_name: document.getElementById('reviewerName')?.value || '',
                            language: langInput.value,
                            tone: toneInput.value
                        })
                    });
                    if (res.status === 419) {
                        window.location.reload();
                        return;
                    }
                    if (res.status === 429) {
                        alert('Please wait a few seconds before generating more drafts.');
                        return;
                    }
                    const data = await res.json();
                    draftsBox.innerHTML = '';
                    (data.drafts || []).forEach((draft, i) => {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'draft-card';
                        b.innerHTML = `<div style="font-size:11px; color:var(--accent); font-weight:700; margin-bottom:4px;">Draft ${i + 1} — Tap to edit</div><div></div>`;
                        b.lastChild.textContent = draft;
                        b.addEventListener('click', () => {
                            document.querySelectorAll('.draft-card').forEach(x => x.classList.remove('picked'));
                            b.classList.add('picked');
                            reviewText.value = draft;
                            aiGenInput.value = '1';
                            reviewText.focus();
                        });
                        draftsBox.appendChild(b);
                    });
                    draftsBox.style.display = 'flex';
                } catch (e) {
                    alert('Could not generate suggestions right now — you can type your review directly.');
                } finally {
                    btnAi.disabled = false;
                    btnAi.innerHTML = origHtml;
                }
            });
        }

        const form = document.getElementById('gymReviewForm');
        const submitBtn = document.getElementById('submitBtn');
        const formErr = document.getElementById('formErr');
        const copyAndGoogleBtn = document.getElementById('copyAndGoogleBtn');
        let lastResponse = null;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            formErr.style.display = 'none';
            if (reviewText.value.trim().length < 5) {
                formErr.textContent = 'Please write a short review or select a draft above.';
                formErr.style.display = 'block';
                return;
            }

            submitBtn.disabled = true;
            submitBtn.textContent = 'Preparing...';
            try {
                const fd = new FormData(form);
                const res = await fetch(submitUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: fd
                });
                if (res.status === 419) {
                    window.location.reload();
                    return;
                }
                if (res.status === 429) {
                    throw new Error('Too many attempts. Please wait a minute and try again.');
                }
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data.message || 'Please check your input and try again.');
                }
                lastResponse = data;
                form.style.display = 'none';
                document.getElementById('finalReviewPreview').textContent = data.review_text;
                const gUrl = data.google_review_url || fallbackGoogleUrl;
                if (gUrl) {
                    copyAndGoogleBtn.setAttribute('href', gUrl);
                } else {
                    copyAndGoogleBtn.removeAttribute('target');
                    copyAndGoogleBtn.setAttribute('href', '#');
                    document.getElementById('copyAndGoogleLabel').textContent = 'Copy Review';
                }
                document.getElementById('googleResultCard').style.display = 'block';
            } catch (err) {
                formErr.textContent = err.message || 'Submission failed. Please try again.';
                formErr.style.display = 'block';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Save & Continue to Google';
            }
        });

        copyAndGoogleBtn.addEventListener('click', (e) => {
            if (!lastResponse) return;
            const text = lastResponse.review_text || '';
            const gUrl = lastResponse.google_review_url || fallbackGoogleUrl;
            safeCopyText(text);
            document.getElementById('copyStatusNote').textContent = 'Review copied to clipboard!';
            if (lastResponse.track_click_url) {
                fetch(lastResponse.track_click_url, {
                    method: 'POST',
                    keepalive: true,
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                }).catch(() => {});
            }
            if (!gUrl) {
                e.preventDefault();
            }
        });
    })();
    </script>
</body>
</html>
