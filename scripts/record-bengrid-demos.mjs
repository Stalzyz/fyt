#!/usr/bin/env node
/**
 * Bengrid Automated 12-Module Real-UI Screen Recorder
 *
 * Usage:
 *   1. Seed clean dummy gym: php artisan db:seed --class=DemoGymSeeder
 *   2. Start server:         php artisan serve --port=8000
 *   3. Record all modules:   node scripts/record-bengrid-demos.mjs --base-url=http://127.0.0.1:8000 --module=all
 *   4. Record one module:    node scripts/record-bengrid-demos.mjs --base-url=http://127.0.0.1:8000 --module=8
 *   5. Mobile viewport:      node scripts/record-bengrid-demos.mjs --viewport=mobile --module=7
 *
 * Outputs clean +faststart H.264 MP4s into public/assets/videos/demos/module-XX-*.mp4
 * so /app/help-center automatically activates "Watch Demo" for each module.
 */

import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { chromium } from 'playwright';

const args = Object.fromEntries(
  process.argv.slice(2).map((arg) => {
    const [k, v] = arg.replace(/^--/, '').split('=');
    return [k, v ?? 'true'];
  })
);

const BASE_URL = (args['base-url'] || process.env.DEMO_BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const TARGET_MODULE = args.module || 'all';
const VIEWPORT_MODE = args.viewport === 'mobile' ? 'mobile' : 'desktop';
const DEMO_EMAIL = process.env.DEMO_OWNER_EMAIL || 'demo.owner@ironpeak.in';
const DEMO_PASS = process.env.DEMO_OWNER_PASS || 'Demo@1234';

const OUT_DIR = path.resolve(
  process.cwd(),
  VIEWPORT_MODE === 'mobile' ? 'public/assets/videos/demos-mobile' : 'public/assets/videos/demos'
);
const TMP_DIR = path.resolve(process.cwd(), 'storage/app/demo-recordings-tmp');
fs.mkdirSync(OUT_DIR, { recursive: true });
fs.mkdirSync(TMP_DIR, { recursive: true });

const VIEWPORT = VIEWPORT_MODE === 'mobile'
  ? { width: 430, height: 764 }
  : { width: 1280, height: 720 };
const VIDEO_SIZE = VIEWPORT;

const OVERLAY_INIT_SCRIPT = () => {
  window.__bengridDemoInit = () => {
    if (document.getElementById('bg-demo-caption')) return;
    const isMob = window.innerWidth <= 520;
    const style = document.createElement('style');
    style.textContent = `
      #bg-demo-caption {
        position: fixed; left: 50%; bottom: ${isMob ? '88px' : '22px'}; transform: translateX(-50%);
        z-index: 999999; background: rgba(20, 21, 23, 0.94); color: #ffffff;
        border: 1.5px solid rgba(247, 172, 43, 0.72); border-radius: ${isMob ? '18px' : '999px'};
        padding: ${isMob ? '9px 16px' : '10px 24px'}; font-family: Inter, -apple-system, sans-serif;
        font-size: ${isMob ? '13px' : '15px'}; font-weight: 600; letter-spacing: 0.01em;
        box-shadow: 0 14px 40px rgba(0,0,0,0.55); pointer-events: none;
        max-width: 90vw; text-align: center; transition: opacity 0.25s ease;
      }
      #bg-demo-cursor {
        position: fixed; left: -40px; top: -40px; width: 22px; height: 22px;
        border-radius: 999px; background: rgba(247, 172, 43, 0.92);
        border: 2.5px solid #ffffff; box-shadow: 0 0 0 6px rgba(247, 172, 43, 0.24);
        z-index: 999999; pointer-events: none;
        transform: translate(-50%, -50%); transition: left 0.35s ease, top 0.35s ease, transform 0.14s ease;
      }
      #bg-demo-cursor.clicking { transform: translate(-50%, -50%) scale(0.76); }
    `;
    document.head.appendChild(style);

    const cap = document.createElement('div');
    cap.id = 'bg-demo-caption';
    cap.style.opacity = '0';
    document.body.appendChild(cap);

    const cur = document.createElement('div');
    cur.id = 'bg-demo-cursor';
    document.body.appendChild(cur);
  };

  window.__setDemoCaption = (text) => {
    window.__bengridDemoInit();
    const cap = document.getElementById('bg-demo-caption');
    if (!cap) return;
    cap.textContent = text;
    cap.style.opacity = text ? '1' : '0';
  };

  window.__moveDemoCursor = (x, y, click = false) => {
    window.__bengridDemoInit();
    const cur = document.getElementById('bg-demo-cursor');
    if (!cur) return;
    cur.style.left = `${x}px`;
    cur.style.top = `${y}px`;
    if (click) {
      cur.classList.add('clicking');
      setTimeout(() => cur.classList.remove('clicking'), 180);
    }
  };
};

async function caption(page, text, waitMs = 1800) {
  await page.evaluate((t) => window.__setDemoCaption && window.__setDemoCaption(t), text);
  await page.waitForTimeout(waitMs);
}

async function smoothClick(page, selector, stepLabel, waitAfter = 1400) {
  if (stepLabel) await caption(page, stepLabel, 700);
  const loc = page.locator(selector).first();
  if (await loc.count()) {
    await loc.scrollIntoViewIfNeeded();
    const box = await loc.boundingBox();
    if (box) {
      const cx = box.x + box.width / 2;
      const cy = box.y + box.height / 2;
      await page.evaluate(([x, y]) => window.__moveDemoCursor && window.__moveDemoCursor(x, y, true), [cx, cy]);
      await page.waitForTimeout(350);
    }
    await loc.click();
    await page.waitForTimeout(waitAfter);
  }
}

async function smoothScroll(page, pixels = 420, waitMs = 1200) {
  await page.evaluate((y) => window.scrollBy({ top: y, behavior: 'smooth' }), pixels);
  await page.waitForTimeout(waitMs);
}

async function safeFill(page, selector, value) {
  const loc = page.locator(selector).first();
  if (await loc.count()) {
    await loc.scrollIntoViewIfNeeded();
    await loc.fill(value);
  }
}

async function loginAsOwner(page) {
  await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle' });
  await page.fill('input[name="email"]', DEMO_EMAIL);
  await page.fill('input[name="password"]', DEMO_PASS);
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');
}

const MODULES = [
  {
    id: 1,
    file: 'module-01-setup.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/dashboard`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 01: First-Time Gym Setup & Brand Theme', 2000);
      await page.goto(`${BASE_URL}/onboarding`, { waitUntil: 'networkidle' });
      await caption(page, 'Step 1: Complete the Guided Gym Setup Checklist', 2200);
      await page.goto(`${BASE_URL}/settings`, { waitUntil: 'networkidle' });
      await caption(page, 'Step 2: Configure Gym Name, Logo & INR Currency', 2200);
      await smoothScroll(page, 380, 1500);
    },
  },
  {
    id: 2,
    file: 'module-02-outlets.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/outlets`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 02: Branches & Printable Reception QR Posters', 2200);
      await smoothScroll(page, 320, 1600);
      await caption(page, 'Download SVG Poster, Pause/Enable or Regenerate QR Anytime', 2400);
    },
  },
  {
    id: 3,
    file: 'module-03-plans.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/membership`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 03: Create Monthly, Quarterly & Yearly Plans', 2400);
      await smoothClick(page, 'a.customModal', 'Click Add Plan to Create Any Custom Membership Tier', 2800);
    },
  },
  {
    id: 4,
    file: 'module-04-register-member.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/trainees/create`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 04: Register Member — Contact, Plan & Auto-Invoice', 2000);
      await smoothScroll(page, 520, 1600);
      await caption(page, 'Enter Height, Weight & Sizes — Live BMI Calculates Automatically', 2200);
      await safeFill(page, '#height_cm', '175');
      await safeFill(page, '#weight_kg', '72');
      await page.waitForTimeout(1400);
      await smoothScroll(page, 460, 1600);
      await caption(page, 'Trigger Instant eSSL Finger or Face Enrolment Right on Sign-Up', 2400);
    },
  },
  {
    id: 5,
    file: 'module-05-member-profile.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/trainees`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 05: Member Directory, Profile & Biometric Overrides', 2200);
      await smoothScroll(page, 320, 1800);
    },
  },
  {
    id: 6,
    file: 'module-06-invoices.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/invoices`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 06: Invoices, Partial UPI/Cash Payments & PDF Receipts', 2400);
      await smoothScroll(page, 340, 1800);
    },
  },
  {
    id: 7,
    file: 'module-07-qr-clock.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/attendances`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 07: Member Reception QR Check-In, Streaks & Live Clock', 2400);
      await smoothScroll(page, 340, 1800);
    },
  },
  {
    id: 8,
    file: 'module-08-biometric.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/app/biometric-doors`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 08: eSSL Biometric Door Lock/Unlock (ADMS Cloud Push)', 2200);
      await smoothClick(page, 'button[data-bs-target="#esslSetupGuide"]', 'Expand the 5-Step ADMS Cloud Setup Guide', 2200);
      await smoothScroll(page, 480, 1800);
      await caption(page, 'Monitor Live Punches, Expired WhatsApp Alerts & ADMS Queue', 2400);
    },
  },
  {
    id: 9,
    file: 'module-09-crm.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/contact`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 09: Enquiries & Leads CRM — 1-Click Convert to Member', 2400);
      await smoothScroll(page, 300, 1600);
    },
  },
  {
    id: 10,
    file: 'module-10-training.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/workouts`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 10: Coaches, Classes, Workouts & Diet Studio', 2200);
      await page.goto(`${BASE_URL}/classes`, { waitUntil: 'networkidle' });
      await caption(page, 'Schedule Group Classes & Assign Coaches', 2000);
    },
  },
  {
    id: 11,
    file: 'module-11-operations.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/expense`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 11: Expenses, WhatsApp Automation & Facility Retail', 2200);
      await page.goto(`${BASE_URL}/locker`, { waitUntil: 'networkidle' });
      await caption(page, 'Assign Lockers, Track Events & Shop Orders', 2000);
    },
  },
  {
    id: 12,
    file: 'module-12-whitelabel.mp4',
    run: async (page) => {
      await page.goto(`${BASE_URL}/whitelabel`, { waitUntil: 'networkidle' });
      await caption(page, 'Module 12: White-Label Portal, Custom Domain & Staff Roles', 2400);
      await smoothScroll(page, 360, 1800);
    },
  },
];

function convertWebmToMp4(webmPath, mp4Path) {
  execFileSync('ffmpeg', [
    '-y', '-i', webmPath,
    '-c:v', 'libx264', '-preset', 'medium', '-crf', '20',
    '-pix_fmt', 'yuv420p', '-movflags', '+faststart',
    mp4Path,
  ], { stdio: 'inherit' });
}

async function main() {
  const selected = TARGET_MODULE === 'all'
    ? MODULES
    : TARGET_MODULE.includes('-')
      ? (() => {
          const [a, b] = TARGET_MODULE.split('-').map(Number);
          return MODULES.filter((m) => m.id >= a && m.id <= b);
        })()
      : MODULES.filter((m) => String(m.id) === String(TARGET_MODULE));

  if (selected.length === 0) {
    console.error(`Unknown --module=${TARGET_MODULE}. Use 1..12 or all.`);
    process.exit(1);
  }

  let browser;
  try {
    browser = await chromium.launch({ headless: true, channel: 'chrome' });
  } catch {
    browser = await chromium.launch({ headless: true });
  }
  try {
    let sharedAuthState = null;

    // Pre-authenticate once in a silent context if Module 1 is not the first clip
    if (selected[0].id !== 1) {
      const authCtx = await browser.newContext({ viewport: VIEWPORT });
      const authPage = await authCtx.newPage();
      await loginAsOwner(authPage);
      sharedAuthState = await authCtx.storageState();
      await authCtx.close();
    }

    for (const mod of selected) {
      console.log(`\nRecording Module ${mod.id} -> ${mod.file} (${VIDEO_SIZE.width}x${VIDEO_SIZE.height}, ${VIEWPORT_MODE})...`);
      const contextOpts = {
        viewport: VIEWPORT,
        deviceScaleFactor: VIEWPORT_MODE === 'mobile' ? 2 : 1,
        isMobile: VIEWPORT_MODE === 'mobile',
        hasTouch: VIEWPORT_MODE === 'mobile',
        recordVideo: { dir: TMP_DIR, size: VIDEO_SIZE },
      };
      if (sharedAuthState) {
        contextOpts.storageState = sharedAuthState;
      }

      const context = await browser.newContext(contextOpts);
      await context.addInitScript(OVERLAY_INIT_SCRIPT);
      const page = await context.newPage();

      // Single smooth login ONLY at the start of Module 1; reuse session for Modules 2..12
      if (!sharedAuthState) {
        await loginAsOwner(page);
        sharedAuthState = await context.storageState();
      }
      await mod.run(page);

      const video = page.video();
      await context.close();

      if (video) {
        const webmPath = await video.path();
        const mp4Path = path.join(OUT_DIR, mod.file);
        convertWebmToMp4(webmPath, mp4Path);
        fs.unlinkSync(webmPath);
        console.log(`Saved ${mp4Path}`);
      }
    }
  } finally {
    await browser.close();
  }
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
