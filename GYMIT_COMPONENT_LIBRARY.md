# GYMIT — Reusable Component Library

All shared UI components live under `resources/views/components/gymit/` and are invoked via Laravel Blade component syntax (`<x-gymit.* />`) or `@include`.

---

## 1. Page & Layout Components

### `<x-gymit.page-header>`
Standardised top workspace header across all roles (Super Admin, Owner, Staff, Coach, Member).
```blade
<x-gymit.page-header
    :title="__('Members Directory')"
    :subtitle="__('Track active memberships, walk-ins, and renewals.')"
    badge="Front Desk"
    badgeTone="primary"
>
    <x-slot:actions>
        <a href="{{ route('trainees.create') }}" class="btn btn-primary">
            <i class="ti ti-user-plus me-1"></i> {{ __('Register Member') }}
        </a>
    </x-slot:actions>
</x-gymit.page-header>
```

### `<x-gymit.section-card>`
Consistent dark surface container with header title, optional subtitle, optional right-aligned actions slot, and body padding.
```blade
<x-gymit.section-card :title="__('Assigned Classes')" :subtitle="__('Your active weekly timetable')">
    <x-slot:actions>
        <a href="{{ route('classes.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('View All') }}</a>
    </x-slot:actions>
    ...
</x-gymit.section-card>
```

---

## 2. Data Display Components

### `<x-gymit.stat-card>`
Metric KPI tile with tabular numerals, semantic tone icon badge (`primary`, `success`, `warning`, `error`, `info`), and supporting meta label.
```blade
<x-gymit.stat-card
    :label="__('Active Members')"
    :value="$result['totalTrainee']"
    :meta="__('Registered across gym')"
    icon="ti-users"
    tone="primary"
/>
```

### `<x-gymit.status-badge>`
Unified semantic status pill mapping 25+ lifecycle states (`active`, `paid`, `approved`, `completed`, `pending`, `draft`, `trial_booked`, `expired`, `unpaid`, `overdue`, `failed`, `inactive`, `registered`, `info`) to consistent GYMIT semantic colours.
```blade
<x-gymit.status-badge status="active" :label="__('Active Member')" />
```

### `<x-gymit.empty-state>`
Guided empty state with icon, headline, explanation, and optional CTA slot.
```blade
<x-gymit.empty-state
    icon="ti-calendar"
    :title="__('No classes scheduled yet')"
    :description="__('Create your first group class to begin booking members.')"
>
    <a href="{{ route('classes.index') }}" class="btn btn-sm btn-primary">{{ __('Browse Classes') }}</a>
</x-gymit.empty-state>
```

---

## 3. Feedback & Overlay Components

### `<x-gymit.alert>`
Unified inline alert banner (`success`, `warning`, `error`, `info`) with semantic left accent and icon.
```blade
<x-gymit.alert type="error" :message="session('error')" />
```

### `components/gymit/quick-create-modal.blade.php` + `public/assets/js/gymit-quick-create.js`
Global stacking modal (`z-index: 1090`) allowing inline creation of `coach`, `category`, `outlet`, `membership_plan`, `finance_type`, and `exercise` from any form without losing state.

### `components/gymit/next-actions.blade.php`
Contextual post-save guidance banner rendered inside `resources/views/admin/content.blade.php` whenever a controller flashes `next_actions`.

---

## 4. Application Shell Components

- **Sidebar** (`resources/views/admin/menu.blade.php`): 6 operational groups, role/permission-driven, verified Tabler icons, bottom profile & logout strip.
- **Header** (`resources/views/admin/header.blade.php`): Responsive sidebar toggle, role workspace badge, Quick Create menu (non-member/non-super-admin), Automation Studio shortcut, Language switcher, Theme Studio trigger, Profile & Settings dropdown.
- **Auth Shell** (`resources/views/layouts/auth.blade.php`): Unified GYMIT dark auth frame with brand lockup, responsive card layout, and password visibility toggle helper.
