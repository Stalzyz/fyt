/* ==========================================================================
   GYMIT — Interactive Visual Workflow Builder Engine
   Wired directly to Laravel AutomationController endpoints (no fake success)
   ========================================================================== */
(function () {
    'use strict';

    const root = document.getElementById('gmWorkflowStudioRoot');
    if (!root) return;

    const cfg = JSON.parse(root.getAttribute('data-config') || '{}');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Node catalog mapped to REAL backend node types supported by AutomationController
    const NODE_CATALOG = {
        trigger: { label: 'Trigger Event', category: 'trigger', icon: 'ti-bolt', desc: 'Starts workflow on real gym event' },
        whatsapp_message: { label: 'Send WhatsApp Message', category: 'action', icon: 'ti-brand-whatsapp', desc: 'Send approved Meta template' },
        email_message: { label: 'Send Email', category: 'action', icon: 'ti-mail', desc: 'Send active branded email template' },
        create_task: { label: 'Create Task', category: 'action', icon: 'ti-checklist', desc: 'Assign operational task to staff' },
        assign_followup: { label: 'Assign Follow-up', category: 'action', icon: 'ti-phone-call', desc: 'Schedule member follow-up' },
        update_member: { label: 'Update Member', category: 'action', icon: 'ti-user-edit', desc: 'Update member attributes/tags' },
        condition: { label: 'Condition (If / Else)', category: 'logic', icon: 'ti-git-branch', desc: 'Evaluate field condition rules' },
        delay: { label: 'Wait / Delay', category: 'logic', icon: 'ti-clock', desc: 'Pause before continuing flow' },
        branch: { label: 'Branch Split', category: 'logic', icon: 'ti-arrows-split-2', desc: 'Route into parallel or conditional paths' },
        wait_for_event: { label: 'Wait for Event', category: 'logic', icon: 'ti-hourglass', desc: 'Wait until a follow-up gym event fires' },
        end: { label: 'End Workflow', category: 'control', icon: 'ti-flag-check', desc: 'Explicitly finish workflow path' },
    };

    // Studio State
    const state = {
        workflowId: null,
        name: 'Membership Renewal Reminder',
        channel: 'whatsapp',
        status: 'draft',
        dirty: false,
        zoom: 1,
        panX: 40,
        panY: 36,
        nodes: [],
        edges: [],
        selectedNodeKey: null,
        connectingFrom: null,
        undoStack: [],
        redoStack: [],
    };

    // DOM References
    const tabs = document.querySelectorAll('[data-studio-tab]');
    const panes = document.querySelectorAll('[data-studio-pane]');
    const nameInput = document.getElementById('gmWfName');
    const channelSelect = document.getElementById('gmWfChannel');
    const statusBadge = document.getElementById('gmWfStatusBadge');
    const unsavedEl = document.getElementById('gmWfUnsaved');
    const unsavedText = document.getElementById('gmWfUnsavedText');
    const bannerEl = document.getElementById('gmWfBanner');
    const bannerText = document.getElementById('gmWfBannerText');
    const canvasWrap = document.getElementById('gmWfCanvasWrap');
    const viewport = document.getElementById('gmWfViewport');
    const nodesLayer = document.getElementById('gmWfNodesLayer');
    const edgesSvg = document.getElementById('gmWfEdgesSvg');
    const inspectorBody = document.getElementById('gmWfInspectorBody');
    const inspectorTitle = document.getElementById('gmWfInspectorTitle');
    const zoomReadout = document.getElementById('gmWfZoomReadout');
    const minimapSvg = document.getElementById('gmWfMinimapSvg');
    const undoBtn = document.getElementById('gmWfUndoBtn');
    const redoBtn = document.getElementById('gmWfRedoBtn');
    const saveBtn = document.getElementById('gmWfSaveBtn');
    const publishBtn = document.getElementById('gmWfPublishBtn');
    const testBtn = document.getElementById('gmWfTestBtn');
    const searchInput = document.getElementById('gmWfLibrarySearch');
    const execWorkflowSelect = document.getElementById('gmExecWorkflowSelect');
    const execTableBody = document.getElementById('gmExecTableBody');
    const execRefreshBtn = document.getElementById('gmExecRefreshBtn');

    function showBanner(type, message) {
        if (!bannerEl || !bannerText) return;
        bannerEl.className = 'gm-wf-banner is-visible gm-wf-banner--' + type;
        bannerText.textContent = message;
    }

    function hideBanner() {
        if (bannerEl) bannerEl.classList.remove('is-visible');
    }

    document.getElementById('gmWfBannerClose')?.addEventListener('click', hideBanner);

    function switchTab(target) {
        tabs.forEach(t => t.classList.toggle('is-active', t.getAttribute('data-studio-tab') === target));
        panes.forEach(p => p.classList.toggle('is-active', p.getAttribute('data-studio-pane') === target));
        if (target === 'executions' && state.workflowId && execWorkflowSelect) {
            execWorkflowSelect.value = String(state.workflowId);
            loadExecutions(state.workflowId);
        }
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', () => switchTab(tab.getAttribute('data-studio-tab')));
    });

    function snapshot() {
        return JSON.stringify({ nodes: state.nodes, edges: state.edges });
    }

    function pushHistory() {
        state.undoStack.push(snapshot());
        if (state.undoStack.length > 40) state.undoStack.shift();
        state.redoStack = [];
        setDirty(true);
        updateToolbarButtons();
    }

    function setDirty(dirty) {
        state.dirty = dirty;
        if (unsavedEl && unsavedText) {
            unsavedEl.classList.toggle('is-dirty', dirty);
            unsavedText.textContent = dirty ? 'Unsaved changes' : 'Saved';
        }
    }

    function updateStatusPill() {
        if (!statusBadge) return;
        const st = String(state.status || 'draft').toLowerCase();
        statusBadge.textContent = st.charAt(0).toUpperCase() + st.slice(1);
        statusBadge.className = 'gm-badge ' + (
            st === 'active' || st === 'published' ? 'gm-badge--success'
            : st === 'paused' ? 'gm-badge--warning'
            : st === 'error' || st === 'failed' ? 'gm-badge--error'
            : ''
        );
    }

    function updateToolbarButtons() {
        if (undoBtn) undoBtn.disabled = state.undoStack.length === 0;
        if (redoBtn) redoBtn.disabled = state.redoStack.length === 0;
        if (testBtn) testBtn.disabled = !state.workflowId;
    }

    function applyTransform() {
        if (!viewport) return;
        viewport.style.transform = `translate(${state.panX}px, ${state.panY}px) scale(${state.zoom})`;
        if (zoomReadout) zoomReadout.textContent = Math.round(state.zoom * 100) + '%';
    }

    function formatEventLabel(eventName) {
        return String(eventName || 'Select trigger').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    }

    function summarizeNode(node) {
        const s = node.settings || {};
        switch (node.type) {
            case 'trigger':
                return s.event_name ? formatEventLabel(s.event_name) : 'Choose trigger event';
            case 'whatsapp_message': {
                const tpl = (cfg.whatsappTemplates || []).find(t => String(t.id) === String(s.template_id));
                return tpl ? `Template: ${tpl.name}` : 'Select approved WA template';
            }
            case 'email_message': {
                const tpl = (cfg.emailTemplates || []).find(t => String(t.id) === String(s.template_id));
                return tpl ? `Template: ${tpl.name}` : 'Select active email template';
            }
            case 'condition':
                return s.field ? `${s.field} ${s.operator || 'equals'} ${s.value ?? ''}` : 'Configure condition rule';
            case 'delay':
                return s.amount ? `Wait ${s.amount} ${s.unit || 'hours'}` : 'Set delay duration';
            case 'create_task':
                return s.title || 'Configure staff task';
            case 'assign_followup':
                return s.note || 'Assign follow-up owner';
            case 'update_member':
                return s.field ? `Set ${s.field}` : 'Configure member update';
            case 'wait_for_event':
                return s.event_name ? `Wait for ${formatEventLabel(s.event_name)}` : 'Select awaited event';
            case 'end':
                return 'Terminate branch execution';
            default:
                return 'Click to configure';
        }
    }

    function isNodeConfigured(node) {
        const s = node.settings || {};
        if (node.type === 'trigger') return Boolean(s.event_name);
        if (node.type === 'whatsapp_message') return Boolean(s.template_id);
        if (node.type === 'email_message') return Boolean(s.template_id);
        if (node.type === 'condition') return Boolean(s.field);
        if (node.type === 'delay') return Number(s.amount) > 0;
        return true;
    }

    function renderEdges() {
        if (!edgesSvg) return;
        edgesSvg.innerHTML = '';
        state.edges.forEach((edge, idx) => {
            const fromNode = state.nodes.find(n => n.key === edge.from_node_key);
            const toNode = state.nodes.find(n => n.key === edge.to_node_key);
            if (!fromNode || !toNode) return;

            const x1 = fromNode.x + 123;
            const y1 = fromNode.y + 126;
            const x2 = toNode.x + 123;
            const y2 = toNode.y;
            const dy = Math.max(48, Math.abs(y2 - y1) * 0.5);
            const d = `M ${x1} ${y1} C ${x1} ${y1 + dy}, ${x2} ${y2 - dy}, ${x2} ${y2}`;

            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', d);
            let cls = 'gm-wf-edge-path';
            if (edge.branch === 'true') cls += ' gm-wf-edge-path--true';
            if (edge.branch === 'false') cls += ' gm-wf-edge-path--false';
            path.setAttribute('class', cls);
            path.setAttribute('title', 'Click to remove connection');
            path.addEventListener('click', (e) => {
                e.stopPropagation();
                pushHistory();
                state.edges.splice(idx, 1);
                renderCanvas();
            });
            edgesSvg.appendChild(path);
        });
    }

    function renderMinimap() {
        if (!minimapSvg) return;
        minimapSvg.innerHTML = '';
        state.nodes.forEach(n => {
            const rect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
            rect.setAttribute('x', String(Math.max(2, Math.min(120, n.x / 10))));
            rect.setAttribute('y', String(Math.max(2, Math.min(62, n.y / 10))));
            rect.setAttribute('width', '22');
            rect.setAttribute('height', '11');
            rect.setAttribute('rx', '2');
            rect.setAttribute('fill', n.key === state.selectedNodeKey ? '#39E600' : '#414C60');
            minimapSvg.appendChild(rect);
        });
    }

    function renderCanvas() {
        if (!nodesLayer) return;
        nodesLayer.innerHTML = '';

        state.nodes.forEach(node => {
            const meta = NODE_CATALOG[node.type] || { label: node.type, category: 'action', icon: 'ti-box' };
            const configured = isNodeConfigured(node);
            const el = document.createElement('div');
            el.className = 'gm-wf-node'
                + (node.key === state.selectedNodeKey ? ' is-selected' : '')
                + (node.settings?.disabled ? ' is-disabled' : '');
            el.style.left = node.x + 'px';
            el.style.top = node.y + 'px';
            el.setAttribute('data-node-key', node.key);

            el.innerHTML = `
                ${node.type !== 'trigger' ? '<div class="gm-wf-port gm-wf-port--in" data-port="in" title="Connect input"></div>' : ''}
                <div class="gm-wf-node__head">
                    <span class="gm-wf-block__icon gm-wf-block__icon--${meta.category}"><i class="ti ${meta.icon}"></i></span>
                    <div style="min-width:0; flex:1;">
                        <div class="gm-wf-node__cat">${meta.category}</div>
                        <div class="gm-wf-node__title text-truncate">${node.label || meta.label}</div>
                    </div>
                </div>
                <div class="gm-wf-node__body">${summarizeNode(node)}</div>
                <div class="gm-wf-node__footer">
                    <span class="gm-badge ${configured ? 'gm-badge--success' : 'gm-badge--warning'}" style="font-size:10px; padding:2px 7px;">
                        ${configured ? 'Configured' : 'Needs Setup'}
                    </span>
                    <span class="text-muted" style="font-family:var(--gm-font-mono); font-size:10px;">${node.key}</span>
                </div>
                ${node.type !== 'end' ? `<div class="gm-wf-port gm-wf-port--out ${state.connectingFrom === node.key ? 'is-connecting' : ''}" data-port="out" title="Click then click another node input to connect"></div>` : ''}
            `;

            // Port interactions
            const outPort = el.querySelector('[data-port="out"]');
            if (outPort) {
                outPort.addEventListener('click', (e) => {
                    e.stopPropagation();
                    state.connectingFrom = (state.connectingFrom === node.key) ? null : node.key;
                    if (state.connectingFrom) {
                        showBanner('info', `Connecting from ${node.key} — click the top port of any target node.`);
                    } else {
                        hideBanner();
                    }
                    renderCanvas();
                });
            }

            const inPort = el.querySelector('[data-port="in"]');
            if (inPort) {
                inPort.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (state.connectingFrom && state.connectingFrom !== node.key) {
                        const exists = state.edges.some(ed => ed.from_node_key === state.connectingFrom && ed.to_node_key === node.key);
                        if (!exists) {
                            pushHistory();
                            const sourceNode = state.nodes.find(n => n.key === state.connectingFrom);
                            const existingFromSource = state.edges.filter(ed => ed.from_node_key === state.connectingFrom).length;
                            const branch = sourceNode?.type === 'condition' ? (existingFromSource === 0 ? 'true' : 'false') : null;
                            state.edges.push({ from_node_key: state.connectingFrom, to_node_key: node.key, branch });
                        }
                        state.connectingFrom = null;
                        hideBanner();
                        renderCanvas();
                    }
                });
            }

            // Select & Drag Node
            el.addEventListener('mousedown', (e) => {
                if (e.target.closest('.gm-wf-port')) return;
                e.stopPropagation();
                state.selectedNodeKey = node.key;
                renderInspector();
                document.querySelectorAll('.gm-wf-node').forEach(n => n.classList.toggle('is-selected', n.getAttribute('data-node-key') === node.key));

                const startX = e.clientX;
                const startY = e.clientY;
                const origX = node.x;
                const origY = node.y;
                let moved = false;

                function onMove(ev) {
                    const dx = (ev.clientX - startX) / state.zoom;
                    const dy = (ev.clientY - startY) / state.zoom;
                    if (Math.abs(dx) > 3 || Math.abs(dy) > 3) moved = true;
                    node.x = Math.max(16, Math.round(origX + dx));
                    node.y = Math.max(16, Math.round(origY + dy));
                    el.style.left = node.x + 'px';
                    el.style.top = node.y + 'px';
                    renderEdges();
                    renderMinimap();
                }

                function onUp() {
                    window.removeEventListener('mousemove', onMove);
                    window.removeEventListener('mouseup', onUp);
                    if (moved) setDirty(true);
                }

                window.addEventListener('mousemove', onMove);
                window.addEventListener('mouseup', onUp);
            });

            nodesLayer.appendChild(el);
        });

        renderEdges();
        renderMinimap();
        applyTransform();
    }

    function renderInspector() {
        if (!inspectorBody || !inspectorTitle) return;
        const node = state.nodes.find(n => n.key === state.selectedNodeKey);
        if (!node) {
            inspectorTitle.textContent = 'Inspector';
            inspectorBody.innerHTML = `
                <div class="gm-empty-state" style="padding: 36px 12px;">
                    <div class="gm-empty-state__icon"><i class="ti ti-click f-20"></i></div>
                    <div class="gm-empty-state__title">Select a node</div>
                    <div class="gm-empty-state__desc">Click any node on the canvas to configure triggers, templates, delays or conditions.</div>
                </div>
            `;
            return;
        }

        const meta = NODE_CATALOG[node.type] || { label: node.type };
        const s = node.settings || {};
        inspectorTitle.textContent = meta.label;

        let specificFields = '';

        if (node.type === 'trigger' || node.type === 'wait_for_event') {
            const eventOpts = (cfg.events || []).map(ev =>
                `<option value="${ev}" ${s.event_name === ev ? 'selected' : ''}>${formatEventLabel(ev)} (${ev})</option>`
            ).join('');
            specificFields = `
                <div class="mb-3">
                    <label class="form-label">Supported GYMIT Event</label>
                    <select class="form-select" id="gmInspEvent">
                        <option value="">Select trigger event...</option>
                        ${eventOpts}
                    </select>
                </div>
            `;
        } else if (node.type === 'whatsapp_message') {
            const acctOpts = (cfg.whatsappAccounts || []).map(a =>
                `<option value="${a.id}" ${String(s.account_id) === String(a.id) ? 'selected' : ''}>${a.business_display_name || a.business_phone_number} (${a.connection_status})</option>`
            ).join('');
            const tplOpts = (cfg.whatsappTemplates || []).map(t =>
                `<option value="${t.id}" ${String(s.template_id) === String(t.id) ? 'selected' : ''}>${t.name} [${t.status}]</option>`
            ).join('');
            specificFields = `
                <div class="mb-3">
                    <label class="form-label">WhatsApp Account</label>
                    <select class="form-select" id="gmInspWaAccount">
                        <option value="">Select connected account...</option>
                        ${acctOpts}
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Approved Template</label>
                    <select class="form-select" id="gmInspWaTemplate">
                        <option value="">Select APPROVED template...</option>
                        ${tplOpts}
                    </select>
                    <div class="small text-muted mt-1">Publish requires a connected Meta WABA and an APPROVED template.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Recipient Phone Mapping</label>
                    <input class="form-control" id="gmInspRecipient" value="${s.recipient || '{{member.phone_number}}'}" placeholder="{{member.phone_number}}">
                </div>
                <div class="mb-3">
                    <label class="form-label">Fallback Value</label>
                    <input class="form-control" id="gmInspFallback" value="${s.fallback || 'Member'}" placeholder="Fallback display name">
                </div>
            `;
        } else if (node.type === 'email_message') {
            const tplOpts = (cfg.emailTemplates || []).map(t =>
                `<option value="${t.id}" ${String(s.template_id) === String(t.id) ? 'selected' : ''}>${t.name} [${t.status}]</option>`
            ).join('');
            specificFields = `
                <div class="mb-3">
                    <label class="form-label">Active Email Template</label>
                    <select class="form-select" id="gmInspEmailTemplate">
                        <option value="">Select active email template...</option>
                        ${tplOpts}
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Recipient Email Mapping</label>
                    <input class="form-control" id="gmInspRecipient" value="${s.recipient || '{{member.email}}'}" placeholder="{{member.email}}">
                </div>
            `;
        } else if (node.type === 'condition') {
            specificFields = `
                <div class="mb-3">
                    <label class="form-label">Field Path</label>
                    <input class="form-control" id="gmInspField" value="${s.field || 'membership.status'}" placeholder="e.g. membership.status">
                </div>
                <div class="mb-3">
                    <label class="form-label">Operator</label>
                    <select class="form-select" id="gmInspOperator">
                        ${['equals', 'not_equals', 'contains', 'gt', 'lt'].map(op => `<option value="${op}" ${s.operator === op ? 'selected' : ''}>${op}</option>`).join('')}
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Expected Value</label>
                    <input class="form-control" id="gmInspValue" value="${s.value ?? ''}" placeholder="e.g. active">
                </div>
            `;
        } else if (node.type === 'delay') {
            specificFields = `
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Duration</label>
                        <input type="number" min="1" class="form-control" id="gmInspDelayAmount" value="${s.amount || 1}">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Unit</label>
                        <select class="form-select" id="gmInspDelayUnit">
                            ${['minutes', 'hours', 'days'].map(u => `<option value="${u}" ${(s.unit || 'hours') === u ? 'selected' : ''}>${u}</option>`).join('')}
                        </select>
                    </div>
                </div>
            `;
        } else if (node.type === 'create_task' || node.type === 'assign_followup' || node.type === 'update_member') {
            specificFields = `
                <div class="mb-3">
                    <label class="form-label">${node.type === 'update_member' ? 'Field to Update' : 'Title / Note'}</label>
                    <input class="form-control" id="gmInspGenericText" value="${s.title || s.note || s.field || ''}" placeholder="Enter details...">
                </div>
            `;
        }

        inspectorBody.innerHTML = `
            <div class="gm-wf-inspector__section">
                <div class="gm-wf-inspector__label">General</div>
                <div class="mb-3">
                    <label class="form-label">Node Label</label>
                    <input class="form-control" id="gmInspLabel" value="${node.label || meta.label}">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="gmInspEnabled" ${s.disabled ? '' : 'checked'}>
                    <label class="form-check-label" for="gmInspEnabled">Node Enabled</label>
                </div>
            </div>
            <div class="gm-wf-inspector__section">
                <div class="gm-wf-inspector__label">Configuration</div>
                ${specificFields || '<p class="small text-muted mb-0">No extra parameters required for this node.</p>'}
            </div>
            <div class="d-flex flex-column gap-2">
                <button type="button" class="btn btn-primary w-100" id="gmInspApplyBtn">Apply Node Settings</button>
                ${node.type !== 'trigger' ? '<button type="button" class="btn btn-outline-secondary w-100" id="gmInspDeleteBtn" style="color:var(--gm-error); border-color:var(--gm-error-border);">Delete Node</button>' : ''}
            </div>
        `;

        document.getElementById('gmInspApplyBtn')?.addEventListener('click', () => {
            pushHistory();
            node.label = document.getElementById('gmInspLabel')?.value.trim() || meta.label;
            node.settings = node.settings || {};
            node.settings.disabled = !document.getElementById('gmInspEnabled')?.checked;

            if (node.type === 'trigger' || node.type === 'wait_for_event') {
                node.settings.event_name = document.getElementById('gmInspEvent')?.value || '';
            } else if (node.type === 'whatsapp_message') {
                node.settings.account_id = document.getElementById('gmInspWaAccount')?.value || null;
                node.settings.template_id = document.getElementById('gmInspWaTemplate')?.value || null;
                node.settings.recipient = document.getElementById('gmInspRecipient')?.value || '{{member.phone_number}}';
                node.settings.fallback = document.getElementById('gmInspFallback')?.value || 'Member';
            } else if (node.type === 'email_message') {
                node.settings.template_id = document.getElementById('gmInspEmailTemplate')?.value || null;
                node.settings.recipient = document.getElementById('gmInspRecipient')?.value || '{{member.email}}';
            } else if (node.type === 'condition') {
                node.settings.field = document.getElementById('gmInspField')?.value || '';
                node.settings.operator = document.getElementById('gmInspOperator')?.value || 'equals';
                node.settings.value = document.getElementById('gmInspValue')?.value || '';
            } else if (node.type === 'delay') {
                node.settings.amount = Number(document.getElementById('gmInspDelayAmount')?.value || 1);
                node.settings.unit = document.getElementById('gmInspDelayUnit')?.value || 'hours';
            } else if (node.type === 'create_task') {
                node.settings.title = document.getElementById('gmInspGenericText')?.value || '';
            } else if (node.type === 'assign_followup') {
                node.settings.note = document.getElementById('gmInspGenericText')?.value || '';
            } else if (node.type === 'update_member') {
                node.settings.field = document.getElementById('gmInspGenericText')?.value || '';
            }

            renderCanvas();
            showBanner('info', `Updated "${node.label}". Save Draft to persist changes.`);
        });

        document.getElementById('gmInspDeleteBtn')?.addEventListener('click', () => {
            pushHistory();
            state.nodes = state.nodes.filter(n => n.key !== node.key);
            state.edges = state.edges.filter(ed => ed.from_node_key !== node.key && ed.to_node_key !== node.key);
            state.selectedNodeKey = null;
            renderCanvas();
            renderInspector();
        });
    }

    function addNode(type, x, y, presetSettings) {
        pushHistory();
        const key = `${type}_${Date.now().toString(36).slice(-4)}`;
        const meta = NODE_CATALOG[type] || { label: type };
        const node = {
            key,
            type,
            label: meta.label,
            x: x ?? (120 + (state.nodes.length % 3) * 40),
            y: y ?? (60 + state.nodes.length * 165),
            settings: Object.assign({}, presetSettings || {}),
        };

        // Auto-connect from currently selected node or last non-end node
        const parent = state.nodes.find(n => n.key === state.selectedNodeKey && n.type !== 'end')
            || [...state.nodes].reverse().find(n => n.type !== 'end');

        state.nodes.push(node);
        if (parent && type !== 'trigger') {
            state.edges.push({ from_node_key: parent.key, to_node_key: node.key, branch: null });
        }
        state.selectedNodeKey = node.key;
        renderCanvas();
        renderInspector();
    }

    function buildDefinitionPayload() {
        const triggerNode = state.nodes.find(n => n.type === 'trigger');
        const conditionNodes = state.nodes.filter(n => n.type === 'condition');
        return {
            trigger: {
                event_name: triggerNode?.settings?.event_name || (cfg.events?.[0] || 'member_registered'),
            },
            conditions: conditionNodes.map(c => ({
                group: 'and',
                field: c.settings?.field || '',
                operator: c.settings?.operator || 'equals',
                value: c.settings?.value ?? '',
            })),
            nodes: state.nodes.map(n => ({
                key: n.key,
                type: n.type,
                label: n.label,
                x: n.x,
                y: n.y,
                settings: n.settings || {},
            })),
            edges: state.edges.map(e => ({
                from_node_key: e.from_node_key,
                to_node_key: e.to_node_key,
                branch: e.branch || null,
            })),
        };
    }

    function loadWorkflowIntoStudio(wf, definition) {
        state.workflowId = wf ? wf.id : null;
        state.name = wf ? wf.name : 'New Automation Workflow';
        state.channel = wf ? wf.channel : 'email_whatsapp';
        state.status = wf ? wf.status : 'draft';
        state.undoStack = [];
        state.redoStack = [];
        state.connectingFrom = null;

        if (definition && Array.isArray(definition.nodes) && definition.nodes.length > 0) {
            state.nodes = definition.nodes.map((n, idx) => ({
                key: n.key || `node_${idx + 1}`,
                type: n.type || 'trigger',
                label: n.label || (NODE_CATALOG[n.type]?.label || n.type),
                x: typeof n.x === 'number' ? n.x : 180,
                y: typeof n.y === 'number' ? n.y : 40 + idx * 170,
                settings: n.settings || {},
            }));
            state.edges = Array.isArray(definition.edges) ? definition.edges.map(e => ({ ...e })) : [];
        } else {
            const defaultEvent = definition?.trigger?.event_name || cfg.events?.[0] || 'member_registered';
            state.nodes = [
                { key: 'trigger_1', type: 'trigger', label: 'Trigger Event', x: 200, y: 40, settings: { event_name: defaultEvent } },
                { key: 'delay_1', type: 'delay', label: 'Wait / Delay', x: 200, y: 220, settings: { amount: 1, unit: 'hours' } },
                { key: 'whatsapp_1', type: 'whatsapp_message', label: 'Send WhatsApp Message', x: 200, y: 400, settings: { recipient: '{{member.phone_number}}' } },
            ];
            state.edges = [
                { from_node_key: 'trigger_1', to_node_key: 'delay_1', branch: null },
                { from_node_key: 'delay_1', to_node_key: 'whatsapp_1', branch: null },
            ];
        }

        if (nameInput) nameInput.value = state.name;
        if (channelSelect) channelSelect.value = state.channel;
        state.selectedNodeKey = state.nodes[0]?.key || null;
        setDirty(false);
        updateStatusPill();
        updateToolbarButtons();
        renderCanvas();
        renderInspector();
    }

    async function saveDraft() {
        const name = nameInput?.value.trim() || 'Untitled Workflow';
        const channel = channelSelect?.value || 'email_whatsapp';
        const payload = {
            name,
            channel,
            definition: buildDefinitionPayload(),
        };

        const url = state.workflowId
            ? cfg.routes.update.replace('__ID__', state.workflowId)
            : cfg.routes.store;
        const method = state.workflowId ? 'PUT' : 'POST';

        saveBtn.disabled = true;
        try {
            const res = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok) {
                const msg = data.message || Object.values(data.errors || {}).flat().join(' ') || 'Save failed.';
                showBanner('error', msg);
                return false;
            }
            state.workflowId = data.workflow.id;
            state.name = data.workflow.name;
            state.status = data.workflow.status;
            setDirty(false);
            updateStatusPill();
            updateToolbarButtons();
            showBanner('success', `Draft saved (v${data.version?.version ?? data.workflow.current_version}). Publish to activate live execution.`);
            return true;
        } catch (err) {
            showBanner('error', 'Network error while saving draft.');
            return false;
        } finally {
            saveBtn.disabled = false;
        }
    }

    async function publishWorkflow() {
        if (!state.workflowId || state.dirty) {
            const saved = await saveDraft();
            if (!saved) return;
        }

        publishBtn.disabled = true;
        try {
            const url = cfg.routes.publish.replace('__ID__', state.workflowId);
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            });
            const data = await res.json();
            if (!res.ok) {
                const msg = data.message || Object.values(data.errors || {}).flat().join(' ') || 'Publish validation failed.';
                showBanner('error', `Cannot publish: ${msg}`);
                return;
            }
            state.status = data.workflow?.status || 'active';
            updateStatusPill();
            showBanner('success', `Workflow published and active (v${data.version?.version ?? ''}). Live gym events will now execute this flow.`);
        } catch (err) {
            showBanner('error', 'Network error while publishing workflow.');
        } finally {
            publishBtn.disabled = false;
        }
    }

    async function testWorkflow() {
        if (!state.workflowId) {
            showBanner('info', 'Save the workflow first before queueing a test execution.');
            return;
        }
        testBtn.disabled = true;
        try {
            const url = cfg.routes.test.replace('__ID__', state.workflowId);
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ payload: { source: 'studio_test' } }),
            });
            const data = await res.json();
            if (!res.ok) {
                showBanner('error', data.message || 'Could not dispatch test execution.');
                return;
            }
            showBanner('info', `Test execution queued (#${data.execution?.id ?? ''}). View real status in Execution Monitor.`);
        } catch (err) {
            showBanner('error', 'Network error while queueing test run.');
        } finally {
            testBtn.disabled = false;
        }
    }

    async function loadExecutions(workflowId) {
        if (!execTableBody) return;
        if (!workflowId) {
            execTableBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Select a workflow to inspect execution history.</td></tr>';
            return;
        }
        execTableBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Loading executions...</td></tr>';
        try {
            const url = cfg.routes.executions.replace('__ID__', workflowId);
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            const rows = json.data || [];
            if (!rows.length) {
                execTableBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No executions recorded for this workflow yet.</td></tr>';
                return;
            }
            execTableBody.innerHTML = rows.map(ex => `
                <tr>
                    <td><code>#${ex.id}</code><div class="small text-muted">${ex.trigger_event_id || ''}</div></td>
                    <td><span class="gm-badge gm-badge--info">${ex.channel || '—'}</span></td>
                    <td><span class="gm-badge ${ex.status === 'failed' ? 'gm-badge--error' : (ex.status === 'scheduled' ? 'gm-badge--warning' : 'gm-badge--success')}">${ex.status}</span></td>
                    <td>${(ex.steps || []).length} step(s)</td>
                    <td class="small">${ex.started_at || ex.created_at || '—'}</td>
                </tr>
            `).join('');
        } catch (err) {
            execTableBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Failed to load execution logs.</td></tr>';
        }
    }

    // Bind Library Drag & Click
    document.querySelectorAll('.gm-wf-block').forEach(block => {
        const type = block.getAttribute('data-node-type');
        const presetEvent = block.getAttribute('data-preset-event');
        block.addEventListener('click', () => {
            addNode(type, null, null, presetEvent ? { event_name: presetEvent } : {});
        });
        block.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', JSON.stringify({ type, presetEvent }));
        });
    });

    canvasWrap?.addEventListener('dragover', (e) => e.preventDefault());
    canvasWrap?.addEventListener('drop', (e) => {
        e.preventDefault();
        try {
            const data = JSON.parse(e.dataTransfer.getData('text/plain'));
            const rect = canvasWrap.getBoundingClientRect();
            const x = Math.max(16, Math.round((e.clientX - rect.left - state.panX) / state.zoom - 120));
            const y = Math.max(16, Math.round((e.clientY - rect.top - state.panY) / state.zoom - 40));
            addNode(data.type, x, y, data.presetEvent ? { event_name: data.presetEvent } : {});
        } catch (_) {}
    });

    // Canvas Panning
    canvasWrap?.addEventListener('mousedown', (e) => {
        if (e.target.closest('.gm-wf-node')) return;
        const startX = e.clientX;
        const startY = e.clientY;
        const origPanX = state.panX;
        const origPanY = state.panY;

        function onMove(ev) {
            state.panX = origPanX + (ev.clientX - startX);
            state.panY = origPanY + (ev.clientY - startY);
            applyTransform();
        }
        function onUp() {
            window.removeEventListener('mousemove', onMove);
            window.removeEventListener('mouseup', onUp);
        }
        window.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp);
    });

    // Collapsible Library Categories & Search
    document.querySelectorAll('.gm-wf-cat__toggle').forEach(btn => {
        btn.addEventListener('click', () => btn.closest('.gm-wf-cat')?.classList.toggle('is-collapsed'));
    });

    searchInput?.addEventListener('input', () => {
        const q = searchInput.value.trim().toLowerCase();
        document.querySelectorAll('.gm-wf-block').forEach(b => {
            const text = b.textContent.toLowerCase();
            b.style.display = text.includes(q) ? 'flex' : 'none';
        });
    });

    // Toolbar Controls
    undoBtn?.addEventListener('click', () => {
        if (!state.undoStack.length) return;
        state.redoStack.push(snapshot());
        const prev = JSON.parse(state.undoStack.pop());
        state.nodes = prev.nodes;
        state.edges = prev.edges;
        renderCanvas();
        renderInspector();
        updateToolbarButtons();
    });

    redoBtn?.addEventListener('click', () => {
        if (!state.redoStack.length) return;
        state.undoStack.push(snapshot());
        const next = JSON.parse(state.redoStack.pop());
        state.nodes = next.nodes;
        state.edges = next.edges;
        renderCanvas();
        renderInspector();
        updateToolbarButtons();
    });

    document.getElementById('gmWfZoomIn')?.addEventListener('click', () => { state.zoom = Math.min(1.5, +(state.zoom + 0.1).toFixed(2)); applyTransform(); });
    document.getElementById('gmWfZoomOut')?.addEventListener('click', () => { state.zoom = Math.max(0.5, +(state.zoom - 0.1).toFixed(2)); applyTransform(); });
    document.getElementById('gmWfZoomReset')?.addEventListener('click', () => { state.zoom = 1; state.panX = 40; state.panY = 36; applyTransform(); });

    saveBtn?.addEventListener('click', saveDraft);
    publishBtn?.addEventListener('click', publishWorkflow);
    testBtn?.addEventListener('click', testWorkflow);
    nameInput?.addEventListener('input', () => setDirty(true));
    channelSelect?.addEventListener('change', () => setDirty(true));

    // Open New / Existing Workflow Triggers from Workflows Table
    document.querySelectorAll('[data-open-new-workflow]').forEach(btn => {
        btn.addEventListener('click', () => {
            loadWorkflowIntoStudio(null, null);
            switchTab('studio');
        });
    });

    document.querySelectorAll('[data-edit-workflow]').forEach(btn => {
        btn.addEventListener('click', () => {
            const wf = JSON.parse(btn.getAttribute('data-edit-workflow'));
            const def = (cfg.definitions || {})[wf.id] || null;
            loadWorkflowIntoStudio(wf, def);
            switchTab('studio');
        });
    });

    document.querySelectorAll('[data-view-executions]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-view-executions');
            if (execWorkflowSelect) execWorkflowSelect.value = id;
            switchTab('executions');
            loadExecutions(id);
        });
    });

    execWorkflowSelect?.addEventListener('change', () => loadExecutions(execWorkflowSelect.value));
    execRefreshBtn?.addEventListener('click', () => loadExecutions(execWorkflowSelect?.value));

    // Initialise Studio with Starter Blueprint
    loadWorkflowIntoStudio(null, null);
})();
