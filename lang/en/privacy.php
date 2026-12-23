<?php

declare(strict_types=1);

return [
    'title' => 'Privacy policy',
    'last_updated' => 'Last updated: :date',
    'footer_link' => 'Privacy policy',

    'controller' => [
        'title' => 'Who we are',
        'body' => 'Tutora supports the teaching business of :name, an independent teacher registered in France as an auto-entrepreneur. It is used to organise their online lessons. :name is the data controller.',
        'contact' => 'For any question about your data, write to:',
    ],

    'data' => [
        'title' => 'Data we collect',
        'intro' => 'We only collect what is needed to organise your lessons:',
        'items' => [
            'identity' => 'your name, email address and phone number;',
            'lessons' => 'your lessons.',
        ],
        'no_sharing' => 'Your data is never sold, never used for advertising and only shared when it is needed to run your lessons.',
    ],

    'google' => [
        'title' => 'Google Calendar',
        'body' => 'When the teacher connects her Google Calendar, Tutora reads her list of calendars so she can choose one, then adds, updates and removes lesson events in it, including the student\'s name and contact details. Google data is only shared with our hosting provider, and is never sold or used for advertising. It is encrypted in transit, only accessible after login, and the access Google grants us is stored encrypted. The teacher can disconnect at any time in Settings, which revokes and deletes that access. Any remaining lesson data is deleted on request or when the account is closed.',
        'limited_use_before' => 'Tutora\'s use and transfer to any other app of information received from Google APIs will adhere to the',
        'limited_use_link' => 'Google API Services User Data Policy',
        'limited_use_after' => ', including the Limited Use requirements.',
    ],

    'hosting' => [
        'title' => 'Hosting',
        'body' => 'Your data is hosted in Canada, under the European Commission\'s adequacy decision for commercial organisations.',
    ],

    'retention' => [
        'title' => 'Retention',
        'body' => 'Data is kept for as long as your account is in use, then deleted.',
    ],

    'rights' => [
        'title' => 'Your rights',
        'body' => 'Under the GDPR, you can access, correct, delete or export your data, object to or restrict its processing, by writing to the contact address above.',
        'complaint' => 'You can also file a complaint with the French data protection authority, the CNIL:',
    ],
];
