<?php

return [
    'disposable_email_audit_logs' => env('DISPOSABLE_EMAIL_AUDIT_LOGS_ENABLED', false),
    'corporate_registrations' => env('HQ_CORPORATE_REGISTRATIONS_ENABLED', false),
    'patient_auth_events_log' => env('PATIENT_AUTH_EVENTS_LOG_ENABLED', false),
    'crm_auth_events_log' => env('CRM_AUTH_EVENTS_LOG_ENABLED', false),
    'support_view_sessions_log' => env('HQ_SUPPORT_VIEW_SESSIONS_LOG_ENABLED', true),
    'platform_insights' => env('HQ_PLATFORM_INSIGHTS_ENABLED', false),
    'support_investigation' => env('HQ_SUPPORT_INVESTIGATION_ENABLED', true),
    'support_search' => env('HQ_SUPPORT_SEARCH_ENABLED', true),
    'customer_mvp' => env('HQ_CUSTOMER_MVP_ENABLED', false),
    'rx_user_hard_delete' => env('HQ_RX_USER_HARD_DELETE_ENABLED', false),
    'ccs_form_templates' => env('HQ_CCS_FORM_TEMPLATES_ENABLED', false),
    'credit_usage_log' => env('HQ_CREDIT_USAGE_LOG_ENABLED', false),
];

