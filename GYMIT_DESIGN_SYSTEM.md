# GYMIT — Global Design System Specification

**Token Source of Truth**: `public/assets/css/gymit-tokens.css`  
**Global Component & Layout Layer**: `public/assets/css/gymit-system.css`  
**Dynamic Theme Bridge**: `resources/views/admin/theme_vars.blade.php`

---

## 1. Colour System (Semantic Tokens)

Never hardcode hex colours inside individual views. Reference semantic CSS variables:

| Token | Default Value | Role / Usage |
|---|---|---|
| `--gm-primary` | `#39E600` | Primary brand accent, primary CTAs, active nav indicator |
| `--gm-primary-ink` | `#081205` | High-contrast text on primary `#39E600` buttons |
| `--gm-bg` | `#10131B` | Main application canvas and auth backdrop |
| `--gm-surface` | `#191F2B` | Sidebar, header, standard cards, table containers |
| `--gm-surface-elevated` | `#202735` | Modals, drawers, dropdowns, inputs, elevated widgets |
| `--gm-surface-hover` | `#252E3D` | Interactive row/item hover states |
| `--gm-border` | `#303847` | Hairline dividers, card borders, input outlines |
| `--gm-text-primary` | `#FFFFFF` | Page titles, headings, primary metric values |
| `--gm-text-secondary` | `#B6BECA` | Standard body copy, table cells, labels |
| `--gm-text-muted` | `#8993A3` | Captions, helper text, metadata, placeholders |
| `--gm-success` | `#22C985` | Active, paid, completed, approved, connected |
| `--gm-warning` | `#F5B942` | Pending, trial booked, draft, expiring soon, partial |
| `--gm-error` | `#F06464` | Expired, unpaid, overdue, failed, destructive actions |
| `--gm-info` | `#559BFF` | Registered (no plan), new enquiry, informational badges |

---

## 2. Typography Scale

- **Primary Font Family**: `Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif`
- **Monospace / Metric Alignment**: `JetBrains Mono` (code/IDs) + `font-variant-numeric: tabular-nums` on KPIs & currency columns.

| Level | Size | Weight | Line Height | Usage |
|---|---|---|---|---|
| Page Title (`h1`/`h2`) | `24px` (`1.5rem`) | `700` | `1.25` | Top of every authenticated workspace |
| Section Heading (`h4`) | `18px` (`1.125rem`) | `600` | `1.3` | Major module sections |
| Card Heading (`h5`) | `15px` (`0.9375rem`) | `600` | `1.35` | Card headers & modal titles |
| Body / Table Cell | `14px` (`0.875rem`) | `400` | `1.5` | General prose and data rows |
| Label / Button | `13px` (`0.8125rem`) | `500–600` | `1.25` | Form labels, primary/secondary buttons |
| Helper / Caption | `12px` (`0.75rem`) | `400–600` | `1.4` | Metadata, table headers, sidebar group labels |
| Numeric Metric | `26–28px` | `700` | `1.15` | KPI Stat Card values (`tabular-nums`) |

---

## 3. Spacing Scale (4px Base Grid)

| Token | Value | Standard Usage |
|---|---|---|
| `--gm-space-1` | `4px` | Inline icon gaps, micro spacing |
| `--gm-space-2` | `8px` | Tight button groups, badge padding |
| `--gm-space-3` | `12px` | Sidebar item padding, form grid gaps |
| `--gm-space-4` | `16px` | Card padding (compact), modal header/footer |
| `--gm-space-5` | `20px` | Standard card body padding, modal body padding |
| `--gm-space-6` | `24px` | Page outer padding, section vertical rhythm |
| `--gm-space-8` | `32px` | Auth card padding, empty state padding |

---

## 4. Borders, Radius & Elevation

| Token | Value | Usage |
|---|---|---|
| `--gm-radius-xs` | `6px` | Small badges, icon buttons |
| `--gm-radius-sm` | `8px` | Inputs, selects, standard buttons, nav items |
| `--gm-radius-md` | `12px` | Cards, stat tiles, alert banners |
| `--gm-radius-lg` | `14px` | Modals, auth containers, drawers |
| `--gm-radius-pill` | `999px` | Status pills, workspace chips |
| `--gm-shadow-focus` | `0 0 0 3px var(--gm-primary-ring)` | Accessible keyboard focus ring |

---

## 5. Interaction & Accessibility Rules

- **Primary Action Restraint**: At most one `#39E600` primary CTA per viewport/modal; secondary actions use `btn-outline-secondary` or `btn-secondary`.
- **Keyboard Focus**: Visible `:focus-visible` outlines on all links, inputs, and buttons.
- **Reduced Motion**: `@media (prefers-reduced-motion: reduce)` disables non-essential transitions globally.
- **Responsive Breakpoints**: Desktop (`>=1200px`), Laptop (`992px–1199px`), Tablet (`768px–991px`), Mobile (`<768px`) with collapsible drawer sidebar and horizontal-scroll table wrappers.
