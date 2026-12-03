<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ------------------------------------------------------------------
        // WhatsApp Cloud API
        // ------------------------------------------------------------------
        Schema::create('whatsapp_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('outlet_id')->nullable();
            $table->string('waba_id');
            $table->string('phone_number_id');
            $table->string('business_phone_number')->nullable();
            $table->string('business_display_name')->nullable();
            $table->string('app_id')->nullable();
            $table->string('graph_api_version')->default('v20.0');
            $table->string('webhook_verify_token')->nullable();
            $table->string('connection_status')->default('not_connected'); // not_connected|incomplete|connected|auth_failed|webhook_pending|webhook_connected|permission_error|disconnected
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamp('last_template_synced_at')->nullable();
            $table->unsignedInteger('approved_template_count')->default(0);
            $table->unsignedInteger('rejected_template_count')->default(0);
            $table->unsignedInteger('pending_template_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['organization_id', 'waba_id', 'phone_number_id']);
            $table->index('organization_id');
            $table->index('connection_status');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('whatsapp_credentials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('whatsapp_account_id');
            $table->string('credential_type')->default('access_token'); // access_token|app_secret|webhook_secret
            $table->text('encrypted_value'); // Laravel Crypt::encryptString
            $table->timestamps();
            $table->unique(['whatsapp_account_id', 'credential_type']);
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('whatsapp_account_id')->references('id')->on('whatsapp_accounts')->cascadeOnDelete();
        });

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('whatsapp_account_id');
            $table->string('external_id')->nullable(); // Meta template id when returned
            $table->string('name');
            $table->string('category')->default('UTILITY'); // MARKETING|UTILITY|AUTHENTICATION
            $table->string('language')->default('en');
            $table->string('status')->default('UNKNOWN'); // APPROVED|PENDING|REJECTED|PAUSED|DISABLED|UNKNOWN
            $table->string('header_type')->nullable(); // TEXT|IMAGE|VIDEO|DOCUMENT|NONE
            $table->json('components')->nullable();
            $table->json('buttons')->nullable();
            $table->text('body')->nullable();
            $table->text('footer')->nullable();
            $table->timestamp('meta_updated_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['organization_id', 'whatsapp_account_id', 'name', 'language'], 'wa_templates_org_name_lang_unique');
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'category']);
            $table->index('whatsapp_account_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('whatsapp_account_id')->references('id')->on('whatsapp_accounts')->cascadeOnDelete();
        });

        Schema::create('whatsapp_template_components', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('whatsapp_template_id');
            $table->string('component_type'); // HEADER|BODY|FOOTER|BUTTONS
            $table->string('format')->nullable(); // TEXT|IMAGE|VIDEO|DOCUMENT
            $table->text('text')->nullable();
            $table->json('example')->nullable();
            $table->json('buttons')->nullable();
            $table->json('variables')->nullable();
            $table->timestamps();
            $table->index('organization_id');
            $table->index('whatsapp_template_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('whatsapp_template_id')->references('id')->on('whatsapp_templates')->cascadeOnDelete();
        });

        Schema::create('whatsapp_template_sync_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('whatsapp_account_id');
            $table->string('status')->default('success'); // running|success|failed
            $table->unsignedInteger('templates_synced')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index('organization_id');
            $table->index('whatsapp_account_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('whatsapp_account_id')->references('id')->on('whatsapp_accounts')->cascadeOnDelete();
        });

        Schema::create('whatsapp_conversations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('whatsapp_account_id')->nullable();
            $table->string('recipient');
            $table->string('contact_name')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable(); // member/user/contact id
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('window_expires_at')->nullable();
            $table->unsignedInteger('unread_count')->default(0);
            $table->timestamps();
            $table->unique(['organization_id', 'whatsapp_account_id', 'recipient'], 'wa_conv_org_account_recipient_unique');
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('whatsapp_account_id')->references('id')->on('whatsapp_accounts')->cascadeOnDelete();
        });

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('whatsapp_account_id')->nullable();
            $table->uuid('whatsapp_template_id')->nullable();
            $table->uuid('whatsapp_conversation_id')->nullable();
            $table->uuid('automation_execution_id')->nullable();
            $table->string('provider_message_id')->nullable();
            $table->string('recipient');
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->string('direction')->default('outbound'); // outbound|inbound
            $table->string('status')->default('pending'); // pending|scheduled|processing|sent|delivered|read|failed|skipped|cancelled|received
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
            $table->unique('provider_message_id');
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'recipient']);
            $table->index('whatsapp_template_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('whatsapp_account_id')->references('id')->on('whatsapp_accounts')->nullOnDelete();
            $table->foreign('whatsapp_template_id')->references('id')->on('whatsapp_templates')->nullOnDelete();
            $table->foreign('whatsapp_conversation_id')->references('id')->on('whatsapp_conversations')->nullOnDelete();
        });

        Schema::create('whatsapp_webhook_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id')->nullable();
            $table->uuid('whatsapp_account_id')->nullable();
            $table->string('provider_event_id')->nullable();
            $table->string('event_type');
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'provider_event_id']);
            $table->index('event_type');
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('whatsapp_account_id')->references('id')->on('whatsapp_accounts')->nullOnDelete();
        });

        // ------------------------------------------------------------------
        // Email
        // ------------------------------------------------------------------
        Schema::create('email_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('outlet_id')->nullable();
            $table->string('provider')->default('smtp'); // smtp|ses|mailgun|postmark|sendgrid|existing
            $table->string('from_name')->nullable();
            $table->string('from_email')->nullable();
            $table->string('reply_to_email')->nullable();
            $table->string('host')->nullable();
            $table->unsignedInteger('port')->nullable();
            $table->string('encryption')->nullable(); // tls|ssl|null
            $table->string('username')->nullable();
            $table->string('connection_status')->default('not_connected');
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('email_credentials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('email_account_id');
            $table->string('credential_type')->default('password'); // password|api_key|webhook_secret
            $table->text('encrypted_value');
            $table->timestamps();
            $table->unique(['email_account_id', 'credential_type']);
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('email_account_id')->references('id')->on('email_accounts')->cascadeOnDelete();
        });

        Schema::create('email_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->string('name');
            $table->string('internal_description')->nullable();
            $table->string('category')->default('Custom Templates');
            $table->string('subject');
            $table->string('preheader')->nullable();
            $table->string('sender_name')->nullable();
            $table->string('sender_email')->nullable();
            $table->string('reply_to_email')->nullable();
            $table->longText('body_html');
            $table->longText('body_text')->nullable();
            $table->string('footer')->nullable();
            $table->json('variables')->nullable();
            $table->string('status')->default('draft'); // draft|active|archived
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'category']);
            $table->index(['organization_id', 'status']);
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('email_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('email_account_id')->nullable();
            $table->uuid('email_template_id')->nullable();
            $table->uuid('automation_execution_id')->nullable();
            $table->string('provider_message_id')->nullable();
            $table->string('recipient');
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->string('subject');
            $table->string('status')->default('pending'); // pending|scheduled|processing|sent|delivered|bounced|complained|failed|skipped|cancelled|opened|clicked
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('clicked_at')->nullable();
            $table->timestamp('bounced_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
            $table->unique('provider_message_id');
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'recipient']);
            $table->index('email_template_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('email_account_id')->references('id')->on('email_accounts')->nullOnDelete();
            $table->foreign('email_template_id')->references('id')->on('email_templates')->nullOnDelete();
        });

        Schema::create('email_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('email_message_id')->nullable();
            $table->string('event_type'); // sent|delivered|bounce|complaint|open|click|unsubscribe
            $table->json('payload')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'event_type']);
            $table->index('email_message_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('email_message_id')->references('id')->on('email_messages')->nullOnDelete();
        });

        Schema::create('email_suppressions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->string('email');
            $table->string('reason'); // unsubscribe|bounce|complaint|manual|invalid
            $table->timestamps();
            $table->unique(['organization_id', 'email']);
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        // ------------------------------------------------------------------
        // Automation
        // ------------------------------------------------------------------
        Schema::create('automation_workflows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('outlet_id')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->string('channel')->default('email'); // email|whatsapp|email_whatsapp
            $table->string('status')->default('draft'); // draft|active|paused|archived
            $table->unsignedInteger('current_version')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('last_executed_at')->nullable();
            $table->unsignedInteger('total_executions')->default(0);
            $table->unsignedInteger('successful_executions')->default(0);
            $table->unsignedInteger('failed_executions')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'channel']);
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('automation_workflow_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('automation_workflow_id');
            $table->unsignedInteger('version');
            $table->json('definition'); // trigger, conditions, delay, nodes, edges, recipient rules
            $table->string('status')->default('draft'); // draft|published|archived
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['automation_workflow_id', 'version'], 'awf_versions_workflow_version_unique');
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('automation_workflow_id')->references('id')->on('automation_workflows')->cascadeOnDelete();
        });

        Schema::create('automation_triggers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('automation_workflow_id');
            $table->uuid('automation_workflow_version_id')->nullable();
            $table->string('event_name'); // only events actually emitted by mygym
            $table->json('config')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'event_name']);
            $table->index('automation_workflow_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('automation_workflow_id')->references('id')->on('automation_workflows')->cascadeOnDelete();
            $table->foreign('automation_workflow_version_id')->references('id')->on('automation_workflow_versions')->nullOnDelete();
        });

        Schema::create('automation_conditions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('automation_workflow_id');
            $table->uuid('automation_workflow_version_id')->nullable();
            $table->string('group')->default('and'); // and|or
            $table->string('field');
            $table->string('operator'); // equals|not_equals|gt|gte|lt|lte|contains|not_contains|in|not_in|days_before|days_after|exists
            $table->json('value')->nullable();
            $table->json('conditions')->nullable(); // nested groups
            $table->timestamps();
            $table->index('automation_workflow_id');
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('automation_workflow_id')->references('id')->on('automation_workflows')->cascadeOnDelete();
            $table->foreign('automation_workflow_version_id')->references('id')->on('automation_workflow_versions')->nullOnDelete();
        });

        Schema::create('automation_nodes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('automation_workflow_id');
            $table->uuid('automation_workflow_version_id')->nullable();
            $table->string('key');
            $table->string('type'); // trigger|condition|delay|whatsapp_message|email_message|wait_for_event|branch|update_member|create_task|assign_followup|end
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->unique(['automation_workflow_id', 'key']);
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('automation_workflow_id')->references('id')->on('automation_workflows')->cascadeOnDelete();
            $table->foreign('automation_workflow_version_id')->references('id')->on('automation_workflow_versions')->nullOnDelete();
        });

        Schema::create('automation_edges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('automation_workflow_id');
            $table->uuid('automation_workflow_version_id')->nullable();
            $table->string('from_node_key');
            $table->string('to_node_key');
            $table->string('branch')->nullable(); // true|false|renewed|not_renewed|...
            $table->json('condition')->nullable();
            $table->timestamps();
            $table->index('automation_workflow_id');
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('automation_workflow_id')->references('id')->on('automation_workflows')->cascadeOnDelete();
            $table->foreign('automation_workflow_version_id')->references('id')->on('automation_workflow_versions')->nullOnDelete();
        });

        Schema::create('automation_schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('automation_workflow_id')->nullable();
            $table->uuid('automation_execution_id')->nullable();
            $table->string('schedule_type'); // immediate|delay|fixed_date|wait_event|relative_expiry|daily|weekly|monthly
            $table->json('payload')->nullable();
            $table->timestamp('run_at');
            $table->string('timezone')->default('UTC');
            $table->string('status')->default('scheduled'); // scheduled|processing|done|failed|cancelled
            $table->timestamps();
            $table->index(['status', 'run_at']);
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('automation_workflow_id')->references('id')->on('automation_workflows')->nullOnDelete();
        });

        Schema::create('automation_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->string('event_name');
            $table->string('trigger_event_id'); // idempotency
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('outlet_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->unique(['organization_id', 'trigger_event_id']);
            $table->index(['organization_id', 'event_name']);
            $table->index('occurred_at');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('automation_executions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('automation_workflow_id');
            $table->uuid('automation_workflow_version_id')->nullable();
            $table->string('trigger_event_id');
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('outlet_id')->nullable();
            $table->string('channel');
            $table->uuid('template_id')->nullable(); // whatsapp_templates or email_templates id
            $table->string('status')->default('pending'); // pending|scheduled|processing|sent|delivered|read|failed|skipped|cancelled
            $table->string('provider_status')->nullable(); // separate provider delivery
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->json('trigger_payload')->nullable();
            $table->json('context')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'automation_workflow_id'], 'automation_exec_org_workflow_index');
            $table->index('trigger_event_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('automation_workflow_id')->references('id')->on('automation_workflows')->cascadeOnDelete();
            $table->foreign('automation_workflow_version_id')->references('id')->on('automation_workflow_versions')->nullOnDelete();
        });

        Schema::create('automation_execution_steps', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('automation_execution_id');
            $table->string('node_key');
            $table->string('node_type');
            $table->string('status')->default('pending');
            $table->json('input')->nullable();
            $table->json('output')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index('automation_execution_id');
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('automation_execution_id')->references('id')->on('automation_executions')->cascadeOnDelete();
        });

        Schema::create('automation_dlq', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->uuid('automation_execution_id')->nullable();
            $table->string('queue')->nullable();
            $table->json('payload');
            $table->text('exception');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamps();
            $table->index('organization_id');
            $table->index('automation_execution_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        // ------------------------------------------------------------------
        // Communication
        // ------------------------------------------------------------------
        Schema::create('communication_consents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->string('channel'); // email|whatsapp
            $table->string('category')->default('transactional'); // transactional|marketing
            $table->string('recipient'); // email or E164 phone
            $table->boolean('consented')->default(false);
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('source')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'channel', 'category', 'recipient'], 'comm_consent_org_chan_cat_recipient');
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('communication_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->string('recipient')->nullable();
            $table->boolean('email_transactional')->default(true);
            $table->boolean('email_marketing')->default(false);
            $table->boolean('whatsapp_transactional')->default(false);
            $table->boolean('whatsapp_marketing')->default(false);
            $table->timestamps();
            $table->unique(['organization_id', 'recipient_id', 'recipient'], 'comm_prefs_org_recipient_unique');
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('communication_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('outlet_id')->nullable();
            $table->string('channel'); // email|whatsapp
            $table->string('recipient');
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->uuid('template_id')->nullable();
            $table->uuid('automation_execution_id')->nullable();
            $table->string('provider_message_id')->nullable();
            $table->string('status');
            $table->json('payload')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['organization_id', 'channel']);
            $table->index(['organization_id', 'status']);
            $table->index('occurred_at');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('communication_idempotency_keys', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('organization_id');
            $table->string('key');
            $table->string('channel')->nullable();
            $table->json('response')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'key']);
            $table->index('organization_id');
            $table->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        foreach ([
            'communication_idempotency_keys','communication_logs','communication_preferences','communication_consents',
            'automation_dlq','automation_execution_steps','automation_executions','automation_events','automation_schedules',
            'automation_edges','automation_nodes','automation_conditions','automation_triggers','automation_workflow_versions','automation_workflows',
            'email_suppressions','email_events','email_messages','email_templates','email_credentials','email_accounts',
            'whatsapp_webhook_events','whatsapp_messages','whatsapp_conversations','whatsapp_template_sync_logs','whatsapp_template_components','whatsapp_templates','whatsapp_credentials','whatsapp_accounts',
        ] as $table) { Schema::dropIfExists($table); }
    }
};
