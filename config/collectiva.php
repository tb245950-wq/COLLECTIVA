<?php

return [
    'logo_max_kb' => (int) env('PARTNER_LOGO_MAX_KB', 2048),
    'logo_max_dimension' => (int) env('PARTNER_LOGO_MAX_DIMENSION', 3000),

    // Key approved gallery entries by event slug. See docs/GRAPHIC_ASSETS.md.
    'galleries' => [],
];
