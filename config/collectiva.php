<?php

return [
    'retention' => [
        'execution_enabled' => (bool) env('RETENTION_EXECUTION_ENABLED', false),
    ],
    // Synthetic participant verification is restricted by LocalSyntheticRegistration
    // to the existing Phantom loopback site or the dedicated isolated UAT runtime.
    'local_synthetic_registration' => (bool) env('LOCAL_SYNTHETIC_REGISTRATION_ENABLED', false),
    'synthetic_uat_instance_id' => env('COLLECTIVA_UAT_INSTANCE_ID'),
    'logo_max_kb' => (int) env('PARTNER_LOGO_MAX_KB', 2048),
    'logo_max_dimension' => (int) env('PARTNER_LOGO_MAX_DIMENSION', 3000),

    // Key approved gallery entries by event slug. See docs/GRAPHIC_ASSETS.md.
    'galleries' => [],

    // Publication of participant contact channels still requires explicit
    // operator approval for the 2027 edition: docs/OFFICIAL_EVENT_INFORMATION.md
    // lists "official participant contact channels" as a pending organizer
    // decision. No personal contact entries are bundled with the application.
    // Keep the flag false until an approved channel and copy are supplied.
    'contact_persons_published' => (bool) env('CONTACT_PERSONS_PUBLISHED', false),

    'contact_persons' => [],

    'public_admin_contacts' => [
        ['name' => 'Ade Galih Budiyanti', 'phone' => '+62 882-2377-8024', 'whatsapp' => '6288223778024'],
        ['name' => 'Kartika Pricilla', 'phone' => '0815-2254-9734', 'whatsapp' => '6281522549734'],
    ],

    // "prelaunch" is an explicit operator declaration that registration is
    // planned but not yet activated, even after the scheduled opening time.
    // The public event, closing boundary and competition flags still gate it.
    'welcome_announcement_state' => env('WELCOME_ANNOUNCEMENT_STATE', 'off'),

    'registration_launch' => [
        'reacceptance_enforced' => true,
        'privacy_policy_version' => env('REGISTRATION_PRIVACY_POLICY_VERSION'),
        'privacy_policy_effective_date' => env('REGISTRATION_PRIVACY_POLICY_EFFECTIVE_DATE'),
        'privacy_policy_file' => env('REGISTRATION_PRIVACY_POLICY_FILE'),
        'privacy_policy_sha256' => env('REGISTRATION_PRIVACY_POLICY_SHA256'),
        'privacy_policy_approved' => (bool) env('REGISTRATION_PRIVACY_POLICY_APPROVED', false),
        'terms_version' => env('REGISTRATION_TERMS_VERSION'),
        'terms_effective_date' => env('REGISTRATION_TERMS_EFFECTIVE_DATE'),
        'terms_file' => env('REGISTRATION_TERMS_FILE'),
        'terms_sha256' => env('REGISTRATION_TERMS_SHA256'),
        'terms_approved' => (bool) env('REGISTRATION_TERMS_APPROVED', false),
        'participant_consent_approved' => (bool) env('REGISTRATION_PARTICIPANT_CONSENT_APPROVED', false),
        'guardian_consent_procedure_approved' => (bool) env('REGISTRATION_GUARDIAN_CONSENT_PROCEDURE_APPROVED', false),
        'child_consent_sop_sha256' => '281e17235483a92dc7ab22f170d2d223e5c09e98af32fa5ff648253e195be88f',
        'retention_policy_approved' => (bool) env('REGISTRATION_RETENTION_POLICY_APPROVED', false),
        'wizard_data_collection_approved' => (bool) env('REGISTRATION_WIZARD_DATA_COLLECTION_APPROVED', false),
    ],

    // Production synchronization is disabled until NETISH target identity and
    // an operator-owned, target-specific permit are configured separately.
    'production_sync' => [
        'enabled' => (bool) env('PRODUCTION_SYNC_ENABLED', false),
        'host' => env('PRODUCTION_SYNC_HOST'),
        'port' => env('PRODUCTION_SYNC_PORT'),
        'database' => env('PRODUCTION_SYNC_DATABASE'),
        'role' => env('PRODUCTION_SYNC_ROLE'),
        'server_address' => env('PRODUCTION_SYNC_SERVER_ADDRESS'),
        'release_revision' => env('PRODUCTION_SYNC_RELEASE_REVISION'),
        'restore_database' => env('PRODUCTION_SYNC_RESTORE_DATABASE'),
        'runtime_uid' => env('PRODUCTION_SYNC_RUNTIME_UID'),
        'permit_sha256' => env('PRODUCTION_SYNC_PERMIT_SHA256'),
    ],

    // Editions whose owner-approved capacity policy is explicitly unlimited
    // (Phase 9.2.1). The administrator form cannot silently store a finite
    // quota for these editions. Changing this list is a reviewed,
    // operator-approved configuration change, not an in-app edit. See
    // docs/REGISTRATION_DATA_DICTIONARY.md and docs/BUSINESS_RULES.md.
    'unlimited_capacity_editions' => [2027],
];
