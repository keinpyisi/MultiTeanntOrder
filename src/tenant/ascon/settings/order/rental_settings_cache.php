<?php

return [
    'enable_rental_system' => true,
    'rental_lead_time_default' => 3,
    'rental_lead_time_buffer' => 2,
    'rental_delivery_days' => [
        0 => 1,
        1 => 2,
        2 => 3,
        3 => 4,
        4 => 5,
    ],
    'rental_hq_order_weekdays' => [
        0 => 1,
        1 => 4,
    ],
    'lead_time_rules' => [
        0 => [
            'name' => '7日固定',
            'ranges' => [
                0 => [
                    'min' => 1,
                    'max' => null,
                    'days' => 7,
                ],
            ],
            'id' => '種別1',
        ],
        1 => [
            'name' => '数量により変動',
            'ranges' => [
                0 => [
                    'min' => 1,
                    'max' => 10,
                    'days' => 15,
                ],
                1 => [
                    'min' => 11,
                    'max' => null,
                    'days' => 30,
                ],
            ],
            'id' => '種別2',
        ],
        2 => [
            'name' => '30日固定',
            'ranges' => [
                0 => [
                    'min' => 1,
                    'max' => null,
                    'days' => 30,
                ],
            ],
            'id' => '種別3',
        ],
    ],
    'default_lead_time_rule' => null,
];
