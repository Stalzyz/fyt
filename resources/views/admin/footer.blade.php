@php
    $DefaultCustomPage = DefaultCustomPage();
    $admin_logo = getSettingsValByName('company_logo');
    $lightLogo = getSettingsValByName('light_logo');
@endphp
<footer class="pc-footer">
    <div class="footer-wrapper container-fluid">
        <div class="row">
            <div class="col-sm-6 my-1">
                <p class="m-0">
                    &copy; {{ date('Y') }} {{ env('APP_NAME') ?: 'Bengrid' }}. All rights reserved. &middot;
                    A product of <a href="https://www.grekam.in" target="_blank" rel="noopener noreferrer" class="text-primary fw-semibold">Grekam</a>
                </p>
            </div>
            <div class="col-sm-6 ms-auto my-1">
                <ul class="list-inline footer-link mb-0 justify-content-sm-end d-flex">
                    @foreach ($DefaultCustomPage as $item)
                        <li class="list-inline-item"><a href="{{ route('page', $item->slug) }}"
                                target="_blank">{{ $item->title }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</footer>
<script src="{{ asset('js/jquery.js') }}"></script>
<!-- Required Js -->
<script src="{{ asset('assets/js/plugins/popper.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/simplebar.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/js/fonts/custom-font.js') }}"></script>
<script>
    var lightLogo = "{{ asset(Storage::url('upload/logo')) . '/' . $lightLogo }}";
    var logo = "{{ asset(Storage::url('upload/logo')) . '/' . $admin_logo }}";
</script>
<script src="{{ asset('assets/js/pcoded.js') }}"></script>
<script src="{{ asset('assets/js/plugins/feather.min.js') }}"></script>


<!-- datatable Js -->
<script src="{{ asset('assets/js/plugins/dataTables.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/dataTables.bootstrap5.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/buttons.colVis.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/buttons.print.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/pdfmake.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/jszip.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/vfs_fonts.js') }}"></script>
<script src="{{ asset('assets/js/plugins/buttons.html5.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/buttons.bootstrap5.min.js') }}"></script>


<!-- [Page Specific JS] start -->
<!-- bootstrap-datepicker -->
<script src="{{ asset('assets/js/plugins/datepicker-full.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/apexcharts.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/peity-vanilla.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/notifier.js') }}"></script>
<script src="{{ asset('assets/js/plugins/choices.min.js') }}"></script>
<script src="{{ asset('assets/js/select2/select2.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/ckeditor/classic/ckeditor.js') }}"></script>

<!-- [Page Specific JS] end -->
@php
    $gmThemeBg = !empty($settings['theme_bg_color']) ? $settings['theme_bg_color'] : '#10131B';
    $gmThemePrimary = !empty($settings['theme_primary_color']) ? $settings['theme_primary_color'] : '#39E600';
    $gmThemeSecondary = !empty($settings['theme_secondary_color']) ? $settings['theme_secondary_color'] : '#191F2B';
    $gmThemeAccent = !empty($settings['theme_accent_color']) ? $settings['theme_accent_color'] : '#559BFF';
@endphp
<form method="post" action="{{ route('theme.settings') }}" id="gmColorThemeForm">
    @csrf
    <div class="offcanvas border-0 pct-offcanvas offcanvas-end gm-theme-drawer" tabindex="-1" id="offcanvas_pc_layout" aria-labelledby="gmThemeDrawerTitle">
        <div class="offcanvas-header justify-content-between align-items-center">
            <div>
                <h5 class="offcanvas-title mb-0" id="gmThemeDrawerTitle">{{ __('Color Theme Settings') }}</h5>
                <div class="small text-muted">{{ __('Customise your workspace palette') }}</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column gap-4">
            {{-- Curated Palettes --}}
            <div>
                <div class="gm-theme-section-label">{{ __('Quick Palettes') }}</div>
                <div class="gm-theme-presets">
                    <button type="button" class="gm-theme-preset" data-preset-bg="#141517" data-preset-primary="#F7AC2B" data-preset-secondary="#202226" data-preset-accent="#F7AC2B">
                        <span class="gm-theme-preset__dots">
                            <span style="background:#141517"></span><span style="background:#F7AC2B"></span><span style="background:#202226"></span><span style="background:#FFBE47"></span>
                        </span>
                        <span>Bengrid Amber</span>
                    </button>
                    <button type="button" class="gm-theme-preset" data-preset-bg="#0B1120" data-preset-primary="#38BDF8" data-preset-secondary="#131C31" data-preset-accent="#818CF8">
                        <span class="gm-theme-preset__dots">
                            <span style="background:#0B1120"></span><span style="background:#38BDF8"></span><span style="background:#131C31"></span><span style="background:#818CF8"></span>
                        </span>
                        <span>Electric Slate</span>
                    </button>
                    <button type="button" class="gm-theme-preset" data-preset-bg="#121010" data-preset-primary="#F97316" data-preset-secondary="#1E1A19" data-preset-accent="#FBBF24">
                        <span class="gm-theme-preset__dots">
                            <span style="background:#121010"></span><span style="background:#F97316"></span><span style="background:#1E1A19"></span><span style="background:#FBBF24"></span>
                        </span>
                        <span>Ember Iron</span>
                    </button>
                    <button type="button" class="gm-theme-preset" data-preset-bg="#0B1412" data-preset-primary="#10B981" data-preset-secondary="#13201D" data-preset-accent="#34D399">
                        <span class="gm-theme-preset__dots">
                            <span style="background:#0B1412"></span><span style="background:#10B981"></span><span style="background:#13201D"></span><span style="background:#34D399"></span>
                        </span>
                        <span>Emerald Carbon</span>
                    </button>
                    <button type="button" class="gm-theme-preset" data-preset-bg="#110F1A" data-preset-primary="#A855F7" data-preset-secondary="#1A1628" data-preset-accent="#38BDF8">
                        <span class="gm-theme-preset__dots">
                            <span style="background:#110F1A"></span><span style="background:#A855F7"></span><span style="background:#1A1628"></span><span style="background:#38BDF8"></span>
                        </span>
                        <span>Violet Studio</span>
                    </button>
                </div>
            </div>

            {{-- 4 Core Theme Color Pickers --}}
            <div class="d-flex flex-column gap-3">
                <div class="gm-theme-section-label mb-0">{{ __('Custom Colors') }}</div>

                <div class="gm-color-row">
                    <div>
                        <label for="gmThemeBgPicker" class="form-label mb-0">{{ __('Background') }}</label>
                        <div class="small text-muted">{{ __('Main application canvas') }}</div>
                    </div>
                    <div class="gm-color-input-group">
                        <input type="color" id="gmThemeBgPicker" class="gm-color-swatch" value="{{ $gmThemeBg }}" data-gm-color-picker="bg">
                        <input type="text" name="theme_bg_color" id="gmThemeBgHex" class="form-control gm-color-hex" value="{{ $gmThemeBg }}" maxlength="7" pattern="^#[A-Fa-f0-9]{6}$" required data-gm-color-hex="bg">
                    </div>
                </div>

                <div class="gm-color-row">
                    <div>
                        <label for="gmThemePrimaryPicker" class="form-label mb-0">{{ __('Primary') }}</label>
                        <div class="small text-muted">{{ __('Primary buttons & active states') }}</div>
                    </div>
                    <div class="gm-color-input-group">
                        <input type="color" id="gmThemePrimaryPicker" class="gm-color-swatch" value="{{ $gmThemePrimary }}" data-gm-color-picker="primary">
                        <input type="text" name="theme_primary_color" id="gmThemePrimaryHex" class="form-control gm-color-hex" value="{{ $gmThemePrimary }}" maxlength="7" pattern="^#[A-Fa-f0-9]{6}$" required data-gm-color-hex="primary">
                    </div>
                </div>

                <div class="gm-color-row">
                    <div>
                        <label for="gmThemeSecondaryPicker" class="form-label mb-0">{{ __('Secondary') }}</label>
                        <div class="small text-muted">{{ __('Sidebar, cards & surfaces') }}</div>
                    </div>
                    <div class="gm-color-input-group">
                        <input type="color" id="gmThemeSecondaryPicker" class="gm-color-swatch" value="{{ $gmThemeSecondary }}" data-gm-color-picker="secondary">
                        <input type="text" name="theme_secondary_color" id="gmThemeSecondaryHex" class="form-control gm-color-hex" value="{{ $gmThemeSecondary }}" maxlength="7" pattern="^#[A-Fa-f0-9]{6}$" required data-gm-color-hex="secondary">
                    </div>
                </div>

                <div class="gm-color-row">
                    <div>
                        <label for="gmThemeAccentPicker" class="form-label mb-0">{{ __('Accent') }}</label>
                        <div class="small text-muted">{{ __('Links, badges & highlights') }}</div>
                    </div>
                    <div class="gm-color-input-group">
                        <input type="color" id="gmThemeAccentPicker" class="gm-color-swatch" value="{{ $gmThemeAccent }}" data-gm-color-picker="accent">
                        <input type="text" name="theme_accent_color" id="gmThemeAccentHex" class="form-control gm-color-hex" value="{{ $gmThemeAccent }}" maxlength="7" pattern="^#[A-Fa-f0-9]{6}$" required data-gm-color-hex="accent">
                    </div>
                </div>
            </div>

            {{-- Live Mini Preview --}}
            <div class="gm-theme-preview">
                <div class="gm-theme-preview__top">
                    <span class="gm-theme-preview__brand">Bengrid</span>
                    <span class="gm-theme-preview__accent">Live Preview</span>
                </div>
                <div class="gm-theme-preview__card">
                    <div class="small text-muted mb-2">{{ __('Sample Workspace Card') }}</div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="gm-theme-preview__btn">{{ __('Primary Action') }}</span>
                        <span class="gm-theme-preview__link">{{ __('Accent Link') }}</span>
                    </div>
                </div>
            </div>

            {{-- Drawer Actions --}}
            <div class="mt-auto pt-3 d-flex flex-column gap-2" style="border-top: 1px solid var(--gm-border);">
                <button type="submit" class="btn btn-primary w-100">{{ __('Save Theme Colors') }}</button>
                <button type="button" class="btn btn-secondary w-100" id="gmThemeResetBtn">{{ __('Reset to Defaults') }}</button>
            </div>
        </div>
    </div>
</form>

@stack('script-page')
<script>
    var successImg = '{{ asset('assets/images/notification/ok-48.png') }}';
    var errorImg = '{{ asset('assets/images/notification/high_priority-48.png') }}';
</script>
<script src="{{ asset('js/theme-color.js') }}?v={{ @filemtime(public_path('js/theme-color.js')) }}"></script>
<script src="{{ asset('assets/js/gymit-quick-create.js') }}?v={{ @filemtime(public_path('assets/js/gymit-quick-create.js')) }}"></script>
<script src="{{ asset('js/custom.js?') }}{{time() }}"></script>
@if ($statusMessage = Session::get('success'))
    <script>
        notifier.show('Success!', '{!! $statusMessage !!}', 'success',
            successImg, 4000);
    </script>
@endif
@if ($statusMessage = Session::get('error'))
    <script>
        notifier.show('Error!', '{!! $statusMessage !!}', 'error',
            errorImg, 4000);
    </script>
@endif
