<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Jornada laboral máxima semanal (Ley 2101 de 2021, reducción gradual)
    |--------------------------------------------------------------------------
    | 48 h antes del 2023-07-15 · 47 h · 46 h · 44 h · 42 h desde 2026-07-15.
    | Se aplica según la FECHA trabajada (semana ISO lunes-domingo).
    | Regla de la empresa: es hora extra lo que pase de 'shift_limit_hours'
    | en el turno o de este límite en la semana, lo que ocurra primero.
    */
    'shift_limit_hours' => 8,

    'weekly_limits' => [
        [
            'from' => '2023-07-15',
            'to'   => '2024-07-14',
            'hours' => 47,
        ],
        [
            'from' => '2024-07-15',
            'to'   => '2025-07-14',
            'hours' => 46,
        ],
        [
            'from' => '2025-07-15',
            'to'   => '2026-07-14',
            'hours' => 44,
        ],
        [
            'from' => '2026-07-15',
            'to'   => null,
            'hours' => 42,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Jornada nocturna (Ley 2466)
    |--------------------------------------------------------------------------
    | Desde 2025-12-25: 19:00 a 06:00, recargo 35%
    */
    'night' => [
        'start_hour' => 19,
        'end_hour'   => 6,
        'surcharge'  => 0.35,
        'effective_from' => '2025-12-25',
    ],

    /*
    |--------------------------------------------------------------------------
    | Recargo dominical/festivo (progresivo)
    |--------------------------------------------------------------------------
    | 80% desde 2025-07-01
    | 90% desde 2026-07-01
    | 100% desde 2027-07-01
    */
    'holiday_surcharge_steps' => [
        ['from' => '2025-07-01', 'value' => 0.80],
        ['from' => '2026-07-01', 'value' => 0.90],
        ['from' => '2027-07-01', 'value' => 1.00],
    ],

    /*
    |--------------------------------------------------------------------------
    | Recargos por horas extra (se mantienen como en tu diseño original)
    |--------------------------------------------------------------------------
    */
    'overtime_surcharges' => [
        'day' => 0.25,
        'night' => 0.75,
        'holiday_day' => 1.00,
        'holiday_night' => 1.50,
    ],
];
