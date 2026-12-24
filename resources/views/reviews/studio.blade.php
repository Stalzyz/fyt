<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>BENGRID Review Studio — Free AI Google Review Generator for Gyms</title>
    <meta name="description" content="Free Google Review Generator for gyms and fitness studios. Let members answer 3 quick questions, draft natural English or Tamil reviews, edit freely, and post on Google.">
    <link rel="canonical" href="{{ url('/review-studio') }}">
    <meta property="og:title" content="BENGRID Review Studio — Free AI Google Review Generator for Gyms">
    <meta property="og:description" content="Create a free branded gym review link and QR poster in 30 seconds. Supports English & Tamil with 100% Google review policy compliance.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/review-studio') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: #F7AC2B;
            --bg: #111215;
            --card: #1a1c20;
            --card-soft: #22252b;
            --border: rgba(255,255,255,0.09);
            --text: #f5f6f8;
            --muted: #9aa0aa;
            --success: #22c55e;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh;
            background: radial-gradient(circle at top center, rgba(247,172,43,0.13), transparent 45%), var(--bg);
            color: var(--text); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .nav {
            max-width: 1080px; margin: 0 auto; padding: 18px 20px;
            display: flex; align-items: center; justify-content: space-between; gap: 14px;
        }
        .nav-brand { font-weight: 800; font-size: 17px; color: var(--text); text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .nav-brand span { color: var(--accent); }
        .nav-links { display: flex; align-items: center; gap: 12px; }
        .nav-link { color: var(--muted); text-decoration: none; font-size: 14px; font-weight: 500; }
        .nav-link:hover { color: var(--text); }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            border: none; border-radius: 12px; padding: 11px 18px;
            font-family: inherit; font-size: 14px; font-weight: 700; cursor: pointer;
            text-decoration: none; transition: opacity 0.15s ease, transform 0.1s ease;
        }
        .btn:active { transform: scale(0.98); }
        .btn-primary { background: var(--accent); color: #111215; }
        .btn-outline { background: transparent; color: var(--text); border: 1px solid var(--border); }
        .btn-sm { padding: 8px 13px; font-size: 13px; }
        .container { max-width: 1080px; margin: 0 auto; padding: 16px 20px 64px; }
        .hero { text-align: center; max-width: 720px; margin: 16px auto 34px; }
        .eyebrow {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 14px; border-radius: 999px;
            background: rgba(247,172,43,0.12); border: 1px solid rgba(247,172,43,0.35);
            color: var(--accent); font-size: 12px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase;
            margin-bottom: 14px;
        }
        h1 { font-size: clamp(28px, 4.4vw, 44px); line-height: 1.15; margin: 0 0 12px; font-weight: 800; letter-spacing: -0.025em; }
        .hero p { color: var(--muted); font-size: 16px; line-height: 1.6; margin: 0; }
        .grid-main { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; align-items: start; }
        @media (max-width: 860px) { .grid-main { grid-template-columns: 1fr; } }
        .card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: 22px; padding: 24px;
            box-shadow: 0 24px 60px rgba(0,0,0,0.35);
        }
        .card h2 { font-size: 19px; margin: 0 0 6px; font-weight: 700; }
        .card-sub { color: var(--muted); font-size: 13.5px; margin: 0 0 18px; line-height: 1.5; }
        label.lbl { display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); margin-bottom: 6px; }
        .field { margin-bottom: 14px; }
        input[type="text"], input[type="url"], input[type="email"], input[type="tel"], select, textarea {
            width: 100%; background: var(--card-soft); border: 1px solid var(--border);
            color: var(--text); border-radius: 12px; padding: 11px 13px;
            font-family: inherit; font-size: 14px; outline: none;
        }
        input:focus, select:focus, textarea:focus { border-color: var(--accent); }
        .pill-row { display: flex; flex-wrap: wrap; gap: 8px; }
        .pill-btn {
            border: 1px solid var(--border); background: var(--card-soft); color: var(--text);
            padding: 7px 12px; border-radius: 999px; font-size: 13px; font-weight: 500; cursor: pointer;
        }
        .pill-btn.active { background: rgba(247,172,43,0.16); border-color: var(--accent); color: var(--accent); font-weight: 600; }
        .draft-box {
            background: var(--card-soft); border: 1px solid var(--border);
            border-radius: 14px; padding: 13px; margin-top: 10px; font-size: 13.5px; line-height: 1.5;
        }
        .created-box {
            display: none; margin-top: 18px; padding: 18px; border-radius: 16px;
            background: rgba(34,197,94,0.08); border: 1px solid rgba(34,197,94,0.35);
        }
        .qr-frame { background: #fff; padding: 10px; border-radius: 12px; display: inline-block; margin: 12px 0; }
        .policy-banner {
            margin-top: 28px; padding: 18px 20px; border-radius: 16px;
            background: var(--card); border: 1px solid var(--border);
            font-size: 13px; color: var(--muted); line-height: 1.6;
        }
        .policy-banner strong { color: var(--text); }
        .cta-band {
            margin-top: 28px; padding: 28px 24px; border-radius: 22px;
            background: linear-gradient(135deg, rgba(247,172,43,0.16), rgba(26,28,32,0.96));
            border: 1px solid rgba(247,172,43,0.4);
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 18px;
        }
        .cta-band h3 { margin: 0 0 6px; font-size: 20px; }
        .cta-band p { margin: 0; color: var(--muted); font-size: 14px; max-width: 560px; }
        .err { color: #f87171; font-size: 13px; margin-top: 8px; display: none; }
    </style>
</head>
<body>
    <header class="nav">
        <a href="{{ url('/') }}" class="nav-brand">
            <span>BENGRID</span> Review Studio
        </a>
        <div class="nav-links">
            <a href="{{ url('/pricing') }}" class="nav-link">Pricing</a>
            <a href="{{ url('/book-demo') }}" class="nav-link">Book Demo</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Start Free Trial</a>
        </div>
    </header>

    <main class="container">
        <section class="hero">
            <div class="eyebrow">Free Tool for Gym Owners</div>
            <h1>Make It Easier for Members to Share Their Experience</h1>
            <p>
                An AI-powered Google Review Generator for gyms and fitness studios. Let members answer 3 simple questions, turn their answers into a natural English or Tamil review draft, edit freely, and post on Google.
            </p>
        </section>

        <div class="grid-main">
            {{-- Left: Create Your Free Shareable Gym Review Page & QR --}}
            <div class="card">
                <h2>Create Your Free Gym Review Page</h2>
                <p class="card-sub">No login required. Get your own shareable link and printable reception QR code in 30 seconds.</p>

                <form id="createStudioForm">
                    @csrf
                    <input type="text" name="website_hp" value="" style="display:none;" tabindex="-1" autocomplete="off">

                    <div class="field">
                        <label class="lbl">Gym / Studio Name *</label>
                        <input type="text" name="gym_name" id="createGymName" required placeholder="e.g. IronPeak Fitness, Coimbatore" value="{{ $prefillGym }}">
                    </div>

                    <div class="field">
                        <label class="lbl">Google Review Link (Optional)</label>
                        <input type="url" name="google_review_url" id="createGoogleUrl" placeholder="https://g.page/r/YOUR_CODE/review" value="{{ $prefillGoogleUrl }}">
                    </div>

                    <div class="field">
                        <label class="lbl">Default Review Language</label>
                        <select name="default_language">
                            <option value="en">English</option>
                            <option value="ta">தமிழ் (Tamil)</option>
                        </select>
                    </div>

                    <div class="field">
                        <label class="lbl">Welcome Message (Optional)</label>
                        <input type="text" name="welcome_message" placeholder="Answer 3 quick questions to draft your review in under a minute.">
                    </div>

                    <div class="field">
                        <label class="lbl">Owner Email or WhatsApp (Optional — for BENGRID updates)</label>
                        <input type="email" name="owner_email" placeholder="owner@yourgym.com">
                    </div>

                    <div class="err" id="createErr"></div>
                    <button type="submit" class="btn btn-primary" style="width:100%;" id="createBtn">Create Free Review Page &amp; QR</button>
                </form>

                <div class="created-box" id="createdBox">
                    <div style="font-weight:700; color:var(--success); margin-bottom:6px;">Your Gym Review Page Is Live</div>
                    <div class="field" style="margin-bottom:10px;">
                        <input type="text" id="createdUrlInput" readonly>
                    </div>
                    <div class="pill-row" style="margin-bottom:10px;">
                        <button type="button" class="btn btn-primary btn-sm" id="copyCreatedUrlBtn">Copy Link</button>
                        <a href="#" target="_blank" rel="noopener" class="btn btn-outline btn-sm" id="openCreatedUrlBtn">Open Live Page</a>
                        <a href="#" target="_blank" rel="noopener" class="btn btn-outline btn-sm" id="waCreatedBtn">Share on WhatsApp</a>
                        <a href="#" class="btn btn-outline btn-sm" id="qrDownloadBtn">Download QR (SVG)</a>
                    </div>
                    <div class="qr-frame" id="createdQrFrame"></div>
                </div>
            </div>

            {{-- Right: Interactive Live AI Draft Sandbox --}}
            <div class="card">
                <h2>Try the AI Review Generator Live</h2>
                <p class="card-sub">Experience how members turn quick answers into natural, editable first-person reviews.</p>

                <div class="field">
                    <label class="lbl">Gym Name</label>
                    <input type="text" id="tryGymName" placeholder="e.g. IronPeak Fitness" value="{{ $prefillGym ?: 'IronPeak Fitness' }}">
                </div>

                <div class="field">
                    <label class="lbl">What did you enjoy about this gym?</label>
                    <input type="text" id="tryQ1" value="Strength & Conditioning, clean equipment">
                </div>

                <div class="field">
                    <label class="lbl">How was your experience with the trainers?</label>
                    <input type="text" id="tryQ2" value="Supportive coaches who correct form">
                </div>

                <div class="field">
                    <label class="lbl">Language &amp; Tone</label>
                    <div class="pill-row" style="margin-bottom:8px;">
                        <button type="button" class="pill-btn active" data-try-lang="en">English</button>
                        <button type="button" class="pill-btn" data-try-lang="ta">தமிழ் (Tamil)</button>
                    </div>
                    <div class="pill-row">
                        <button type="button" class="pill-btn active" data-try-tone="natural">Natural</button>
                        <button type="button" class="pill-btn" data-try-tone="warm">Warm</button>
                        <button type="button" class="pill-btn" data-try-tone="concise">Short</button>
                    </div>
                </div>

                <button type="button" class="btn btn-primary" style="width:100%;" id="tryGenerateBtn">Generate Sample Review Drafts</button>
                <div id="tryDraftsOut"></div>
            </div>
        </div>

        <section class="policy-banner">
            <strong>Google Review Policy &amp; Privacy First:</strong> BENGRID Review Studio never filters or blocks customers based on star rating — every member receives the exact same option to post on Google. AI only polishes the customer's own answers, and members can edit or write their own words freely before copying to Google.
        </section>

        <section class="cta-band">
            <div>
                <h3>Run Your Entire Gym Smarter with BENGRID</h3>
                <p>Memberships, WhatsApp fee reminders, QR attendance streaks, direct eSSL biometric door lock/unlock, and your own white-label gym portal — with a one-time lifetime licence option.</p>
            </div>
            <div class="pill-row">
                <a href="{{ route('register') }}" class="btn btn-primary">Start 7-Day Free Trial</a>
                <a href="{{ url('/book-demo') }}" class="btn btn-outline">Book Live Demo</a>
            </div>
        </section>
    </main>

    <script>
    (function() {
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        let tryLang = 'en';
        let tryTone = 'natural';

        document.querySelectorAll('[data-try-lang]').forEach(b => b.addEventListener('click', () => {
            document.querySelectorAll('[data-try-lang]').forEach(x => x.classList.remove('active'));
            b.classList.add('active');
            tryLang = b.dataset.tryLang;
        }));
        document.querySelectorAll('[data-try-tone]').forEach(b => b.addEventListener('click', () => {
            document.querySelectorAll('[data-try-tone]').forEach(x => x.classList.remove('active'));
            b.classList.add('active');
            tryTone = b.dataset.tryTone;
        }));

        // Live Sandbox Generator
        const tryBtn = document.getElementById('tryGenerateBtn');
        const tryOut = document.getElementById('tryDraftsOut');
        tryBtn.addEventListener('click', async () => {
            const gymName = document.getElementById('tryGymName').value.trim() || 'Our Gym';
            tryBtn.disabled = true;
            tryBtn.textContent = 'Generating...';
            try {
                const res = await fetch(@json(route('review.studio.try_drafts')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({
                        gym_name: gymName,
                        rating: 5,
                        language: tryLang,
                        tone: tryTone,
                        answers: {
                            'What did you enjoy?': document.getElementById('tryQ1').value.trim(),
                            'Trainers experience': document.getElementById('tryQ2').value.trim()
                        }
                    })
                });
                const data = await res.json();
                tryOut.innerHTML = '';
                (data.drafts || []).forEach((d, idx) => {
                    const box = document.createElement('div');
                    box.className = 'draft-box';
                    box.innerHTML = `<div style="font-size:11px; color:var(--accent); font-weight:700; margin-bottom:4px;">Draft ${idx + 1}</div><div></div>`;
                    box.lastChild.textContent = d;
                    tryOut.appendChild(box);
                });
            } catch (_) {
                tryOut.innerHTML = '<div class="err" style="display:block;">Please try again in a moment.</div>';
            } finally {
                tryBtn.disabled = false;
                tryBtn.textContent = 'Generate Sample Review Drafts';
            }
        });

        // Create Free Shareable Gym Review Page
        const createForm = document.getElementById('createStudioForm');
        const createBtn = document.getElementById('createBtn');
        const createErr = document.getElementById('createErr');
        const createdBox = document.getElementById('createdBox');

        createForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            createErr.style.display = 'none';
            createBtn.disabled = true;
            createBtn.textContent = 'Creating...';
            try {
                const fd = new FormData(createForm);
                const res = await fetch(@json(route('review.studio.create')), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data.message || 'Could not create review page.');
                }
                document.getElementById('createdUrlInput').value = data.public_url;
                document.getElementById('openCreatedUrlBtn').href = data.public_url;
                document.getElementById('waCreatedBtn').href = data.whatsapp_url;
                document.getElementById('qrDownloadBtn').href = data.qr_download_url;
                document.getElementById('createdQrFrame').innerHTML = data.qr_svg;
                createdBox.style.display = 'block';
            } catch (err) {
                createErr.textContent = err.message || 'Please check your input and try again.';
                createErr.style.display = 'block';
            } finally {
                createBtn.disabled = false;
                createBtn.textContent = 'Create Free Review Page & QR';
            }
        });

        document.getElementById('copyCreatedUrlBtn').addEventListener('click', () => {
            const val = document.getElementById('createdUrlInput').value;
            navigator.clipboard.writeText(val).then(() => {
                const b = document.getElementById('copyCreatedUrlBtn');
                b.textContent = 'Copied!';
                setTimeout(() => { b.textContent = 'Copy Link'; }, 1800);
            });
        });
    })();
    </script>
</body>
</html>
