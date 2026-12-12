<?php

return [
    'logo_max_kb' => (int) env('PARTNER_LOGO_MAX_KB', 2048),
    'logo_max_dimension' => (int) env('PARTNER_LOGO_MAX_DIMENSION', 3000),

    // Key approved gallery entries by event slug. See docs/GRAPHIC_ASSETS.md.
    'galleries' => [],

    // Publication of participant contact channels still requires explicit
    // operator approval for the 2027 edition: docs/OFFICIAL_EVENT_INFORMATION.md
    // lists "official participant contact channels" as a pending organizer
    // decision. Keep this false until that approval exists so the configured
    // entries remain unpublished on public pages.
    'contact_persons_published' => (bool) env('CONTACT_PERSONS_PUBLISHED', false),

    'contact_persons' => [
        ['name' => 'Ade Galih', 'phone' => '088223778024', 'whatsapp' => '6288223778024'],
        ['name' => 'Lia', 'phone' => '081522549754', 'whatsapp' => '6281522549754'],
    ],

    // Editions whose owner-approved capacity policy is explicitly unlimited
    // (Phase 9.2.1). The administrator form cannot silently store a finite
    // quota for these editions. Changing this list is a reviewed,
    // operator-approved configuration change, not an in-app edit. See
    // docs/REGISTRATION_DATA_DICTIONARY.md and docs/BUSINESS_RULES.md.
    'unlimited_capacity_editions' => [2027],
];
