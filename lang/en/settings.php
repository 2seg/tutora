<?php

declare(strict_types=1);

return [

    'google' => [
        'title' => 'Google Calendar',
        'description' => 'Connect your Google account, then choose the calendar your lessons will go to.',
        'connect' => 'Connect Google Calendar',
        'reconnect' => 'Reconnect',
        'disconnect' => 'Disconnect',
        'disconnect_confirmation' => 'Disconnect Google Calendar?',
        'connection_lost' => 'Tutora can\'t reach your Google calendars. Try again later, or reconnect your account.',

        'calendar' => [
            'label' => 'Calendar for your lessons',
            'placeholder' => 'Choose a calendar',
            'loading' => 'Loading your calendars…',
        ],

        'toast' => [
            'calendar_updated' => 'Calendar saved',
            'disconnected' => 'Google Calendar disconnected',
        ],

        'errors' => [
            'access_denied' => 'You didn\'t give Tutora access to your Google Calendar.',
            'connection_failed' => 'The connection to Google Calendar failed. Please try again and accept all the permissions.',
            'unknown_calendar' => 'This calendar isn\'t available in your Google account.',
        ],
    ],

];
