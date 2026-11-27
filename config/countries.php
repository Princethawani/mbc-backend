<?php

/*
|--------------------------------------------------------------------------
| Available countries
|--------------------------------------------------------------------------
| Returned by GET /api/available-countries for the sign-up / Google
| country picker. `code` is what the app sends as `country` (ISO 3166-1
| alpha-2, the same value registration and PATCH /api/profile/country store).
| Add or remove entries to change what the app offers.
*/

return [
    'active' => [
        ['code' => 'MW', 'name' => 'Malawi', 'dial_code' => '+265'],
        ['code' => 'ZA', 'name' => 'South Africa', 'dial_code' => '+27'],
        ['code' => 'ZM', 'name' => 'Zambia', 'dial_code' => '+260'],
        ['code' => 'MZ', 'name' => 'Mozambique', 'dial_code' => '+258'],
        ['code' => 'TZ', 'name' => 'Tanzania', 'dial_code' => '+255'],
        ['code' => 'ZW', 'name' => 'Zimbabwe', 'dial_code' => '+263'],
        ['code' => 'GB', 'name' => 'United Kingdom', 'dial_code' => '+44'],
        ['code' => 'US', 'name' => 'United States', 'dial_code' => '+1'],
    ],
];
