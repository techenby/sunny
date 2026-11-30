<?php

use App\Support\SunnyApp;

test('shows the maple alternative page', function () {
    $this->get('/alternatives/maple')
        ->assertOk()
        ->assertSee('<title>A Maple alternative for your family - ' . config('app.name') . '</title>', false)
        ->assertSee('<meta name="description" content="Maple closes on December 31, 2026.', false)
        ->assertSee('Maple alternative')
        ->assertSee('A new home for your family&#039;s plans', false)
        ->assertSee('Maple closes on December 31, 2026.')
        ->assertSeeInOrder(['id="move-over"', 'id="comparison"', 'id="better"', 'id="note"', 'id="faq"'], false)
        ->assertSee('Maple and SunnyHome, feature by feature')
        ->assertSee('Not built yet. It&#039;s planned, on the roadmap', false)
        ->assertSee('Where Maple was better')
        ->assertSee('Get started')
        ->assertSee(SunnyApp::url('register'));
});

test('links each moving step to the docs in the app', function () {
    $this->get('/alternatives/maple')
        ->assertOk()
        ->assertSee(SunnyApp::url('docs/users/kiosk/calendar-feeds#get-your-calendar-url'), false)
        ->assertSee(SunnyApp::url('docs/users/recipes#import-from-a-website'), false)
        ->assertSee(SunnyApp::url('docs/users/routines#create-a-routine-in-the-main-app'), false);
});

test('describes the questions with faq structured data', function () {
    $this->get('/alternatives/maple')
        ->assertOk()
        ->assertSee('"@type":"FAQPage"', false)
        ->assertSee('"name":"Do I have to use AI?"', false)
        ->assertSee('"name":"What if SunnyHome shuts down too?"', false);
});
