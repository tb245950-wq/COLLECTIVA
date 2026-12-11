<?php

return [
    'logo_max_kb' => (int) env('PARTNER_LOGO_MAX_KB', 2048),
    'logo_max_dimension' => (int) env('PARTNER_LOGO_MAX_DIMENSION', 3000),

    // Key approved gallery entries by event slug. See docs/GRAPHIC_ASSETS.md.
    'galleries' => [],

    'contact_persons' => [
        ['name' => 'Ade Galih', 'phone' => '088223778024', 'whatsapp' => '6288223778024'],
        ['name' => 'Lia', 'phone' => '081522549754', 'whatsapp' => '6281522549754'],
    ],
];
