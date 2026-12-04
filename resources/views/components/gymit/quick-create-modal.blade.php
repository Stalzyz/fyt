<div id="gmQuickCreateOverlay"
     data-endpoint-base="{{ url('/quick-create') }}"
     style="display:none; position:fixed; inset:0; z-index:1090; background:rgba(10,13,20,0.78); backdrop-filter:blur(6px); align-items:center; justify-content:center; padding:16px;"
     role="dialog"
     aria-modal="true"
     aria-labelledby="gmQcTitle">
    <div style="width:100%; max-width:440px; background:var(--gm-surface-elevated); border:1px solid var(--gm-border-strong); border-radius:var(--gm-radius-lg); box-shadow:var(--gm-shadow-lg); overflow:hidden;">
        <div class="d-flex align-items-center justify-content-between p-3" style="border-bottom:1px solid var(--gm-border);">
            <div>
                <h5 class="mb-0" id="gmQcTitle">Quick Create</h5>
                <div class="small text-muted" id="gmQcSubtitle"></div>
            </div>
            <button type="button" class="btn-close" data-gm-qc-close aria-label="{{ __('Close') }}"></button>
        </div>
        <form id="gmQuickCreateForm" class="p-3">
            <div id="gmQcError" class="alert alert-danger py-2 px-3 small" style="display:none;"></div>
            <div id="gmQcFields"></div>
            <div class="d-flex justify-content-end gap-2 pt-2" style="border-top:1px solid var(--gm-border);">
                <button type="button" class="btn btn-sm btn-secondary" data-gm-qc-close>{{ __('Cancel') }}</button>
                <button type="submit" class="btn btn-sm btn-primary" id="gmQcSubmitBtn">{{ __('Save & Select') }}</button>
            </div>
        </form>
    </div>
</div>
