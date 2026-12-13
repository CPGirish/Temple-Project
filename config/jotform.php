<?php
declare(strict_types=1);

return [
    'webhook_secret' => $_ENV['JOTFORM_WEBHOOK_SECRET'] ?? '',
    'api_key'        => $_ENV['JOTFORM_API_KEY'] ?? '',

    'forms' => [
        'upcoming_event' => [
            'type'           => 'upcoming_event',
            'label'          => 'Upcoming Event',
            'page_title'     => 'Book Seva for Upcoming Event',
            'subtitle'       => 'Your contact details and family Nakshatra information have been pre-filled below. Select your desired pooja services and submit to record them in My Sevas.',
            'active_nav'     => 'upcoming-seva',
            'route'          => '/upcoming-seva',
            'complete_route' => '/upcoming-seva/complete',
            'form_id'        => '211427596488165',
            'url'            => $_ENV['JOTFORM_UPCOMING_SEVA_URL']
                ?? 'https://form.jotform.com/211427596488165',

            'prefill_fields' => [
                'first_name'            => 'name[first]',
                'last_name'             => 'name[last]',
                'email'                 => 'email',
                'phone'                 => 'phoneNumber[full]',
                'family_mode'           => 'table',
                'family_table_field'    => 'sevaSponsor16',
                'family_table_qid'      => '16',
                'family_table_max_rows' => 5,
                'family_table_cols'     => [
                    'gothra'       => 0,
                    'star'         => 1,
                    'rashi'        => 2,
                    'name'         => 3,
                    'relationship' => 4,
                ],
                'primary_nakshatra'     => '',
                'hidden_portal_uid'     => 'portalUserId',
                'hidden_portal_ts'      => 'portalTimestamp',
                'hidden_portal_sig'     => 'portalSignature',
                'hidden_seva_type'      => 'portalSevaType',
            ],

            'response_fields' => [
                'payment_product_field' => 'sevas',
                'service_list_fields'   => [],
                'event_name_field'      => 'eventName',
                'default_event_name'    => 'Upcoming Temple Event Seva',
            ],
        ],

        'pooja_services' => [
            'type'           => 'pooja_services',
            'label'          => 'Pooja Services',
            'page_title'     => 'Pooja Services Request',
            'subtitle'       => 'Your contact details and family Nakshatra information have been pre-filled below. Select your desired pooja services and submit to record them in My Sevas.',
            'active_nav'     => 'pooja-services',
            'route'          => '/pooja-services',
            'complete_route' => '/pooja-services/complete',
            'form_id'        => 'pooja-service-request',
            'url'            => $_ENV['JOTFORM_POOJA_SERVICES_URL']
                ?? 'https://form.jotform.com/txtemple.org/pooja-service-request',

            /**
             * Update these Unique Names under Jotform Builder -> Field Properties -> ADVANCED -> Field Details
             * if they differ on txtemple.org/pooja-service-request.
             */
            'prefill_fields' => [
                'first_name'            => 'name[first]',
                'last_name'             => 'name[last]',
                'email'                 => 'email5',
                'phone'                 => 'phoneNumber',
                // Supported modes: 'table', 'textarea', or 'indexed'
                'family_mode'           => 'table',
                'family_table_field'    => 'sevaSponsor12',
                'family_table_qid'      => '12',
                'family_table_max_rows' => 5,
                'family_table_cols'     => [
                    'gothra'       => 0,
                    'star'         => 1,
                    'rashi'        => 2,
                    'name'         => 3,
                    'relationship' => 4,
                ],
                'family_textarea_field' => 'familyDetails',
                'primary_nakshatra'     => 'nakshatra',
                'hidden_portal_uid'     => 'portalUserId',
                'hidden_portal_ts'      => 'portalTimestamp',
                'hidden_portal_sig'     => 'portalSignature',
                'hidden_seva_type'      => 'portalSevaType',
            ],

            'response_fields' => [
                'payment_product_field' => 'poojaseva10',
                // Fallback field Unique Names if this form uses checkboxes/dropdowns instead of a payment widget
                'service_list_fields'   => ['poojaServices', 'sevaSelection', 'dailyPooja', 'specialSeva'],
                'event_name_field'      => 'poojaType',
                'default_event_name'    => 'Pooja Service Request',
            ],
        ],

        'annual_pooja' => [
            'type'           => 'annual_pooja',
            'label'          => 'Annual Pooja',
            'page_title'     => 'Annual Pooja Sponsorship',
            'subtitle'       => 'Your contact details and family Nakshatra information have been pre-filled below. Complete your annual pooja sponsorship to record it in My Sevas.',
            'active_nav'     => 'annual-pooja',
            'route'          => '/annual-pooja',
            'complete_route' => '/annual-pooja/complete',
            'form_id'        => 'skv-houston-annual-pooja-sponsors',
            'url'            => $_ENV['JOTFORM_ANNUAL_POOJA_URL']
                ?? 'https://form.jotform.com/txtemple.org/skv-houston-annual-pooja-sponsors',

            /**
             * Update these Unique Names under Jotform Builder -> Field Properties -> ADVANCED -> Field Details
             * if they differ on txtemple.org/skv-houston-annual-pooja-sponsors.
             */
            'prefill_fields' => [
                'first_name'            => 'name[first]',
                'last_name'             => 'name[last]',
                'email'                 => 'emailAddress',
                'phone'                 => 'phoneNumber',
                'family_mode'           => 'table',
                'family_table_field'    => 'sevaSponsor16',
                'family_table_qid'      => '16',
                'family_table_max_rows' => 5,
                'family_table_cols'     => [
                    'gothra'       => 0,
                    'star'         => 1,
                    'rashi'        => 2,
                    'name'         => 3,
                    'relationship' => 4,
                ],
                'family_textarea_field' => 'familyDetails',
                'primary_nakshatra'     => 'nakshatra',
                'hidden_portal_uid'     => 'portalUserId',
                'hidden_portal_ts'      => 'portalTimestamp',
                'hidden_portal_sig'     => 'portalSignature',
                'hidden_seva_type'      => 'portalSevaType',
            ],

            'response_fields' => [
                'payment_product_field' => 'myProducts',
                'service_list_fields'   => ['annualPooja', 'sevaSelection', 'sponsorshipType'],
                'event_name_field'      => 'eventName',
                'default_event_name'    => 'Annual Pooja Sponsorship',
            ],
        ],
    ],
];