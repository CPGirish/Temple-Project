<?php
declare(strict_types=1);

/**
 * Static temple branding, timings, and daily pooja schedules.
 * Note: Reference timings should be confirmed by the SKV Houston temple administrator before production launch.
 */
return [
    'name' => 'Shri Krishna Vrundavana',
    'short_name' => 'SKV',
    'location' => 'Houston',
    'address' => '10251 Synott Rd, Sugar Land, TX 77498',
    'phone' => '+1 832-800-1805',
    'timings' => [
        [
            'days' => 'Sat & Sun',
            'slots' => [
                '7:00 AM to 1:00 PM',
                '5:00 PM to 8:00 PM',
            ],
        ],
        [
            'days' => 'Mon – Fri',
            'slots' => [
                '7:00 AM to 12:00 PM',
                '5:00 PM to 8:00 PM',
            ],
        ],
    ],
    'daily_pooja_schedule' => [
        'columns' => ['Friday to Wednesday', 'Thursday'],
        'rows' => [
            [
                'fri_wed_time' => '7:00 AM to 8:00 AM',
                'fri_wed_pooja' => 'Maha Pooja',
                'thu_time' => '7:00 AM to 8:30 AM',
                'thu_pooja' => 'Abhisheka Maha Pooja',
            ],
            [
                'fri_wed_time' => '11:30 AM to 12:00 PM',
                'fri_wed_pooja' => 'Madhyahna Pooja',
                'thu_time' => '11:30 AM to 12:00 PM',
                'thu_pooja' => 'Madhyahna Pooja',
            ],
            [
                'fri_wed_time' => '7:00 PM to 7:30 PM',
                'fri_wed_pooja' => 'Saayam Pooja',
                'thu_time' => '7:00 PM to 8:00 PM',
                'thu_pooja' => 'Saayam Pooja',
            ],
        ],
    ],
    'seva_categories' => ['All', 'Pooja', 'Abhisheka', 'Other'],
];
