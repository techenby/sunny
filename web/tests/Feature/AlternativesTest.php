<?php

use App\Models\User;

test('shows the maple alternative page to guests', function () {
    $this->get(route('alternatives.show', 'maple'))
        ->assertOk()
        ->assertSee('<title>A Maple alternative for your family - ' . config('app.name') . '</title>', false)
        ->assertSee('<meta name="description" content="Maple closes on December 31, 2026.', false)
        ->assertSee('A new home for your family&#039;s plans', false)
        ->assertSee('Maple closes on December 31, 2026.')
        ->assertSeeInOrder(['id="move-over"', 'id="comparison"', 'id="better"', 'id="note"', 'id="faq"'], false)
        ->assertSee('Maple and SunnyHome, feature by feature')
        ->assertSee('Not built yet. It&#039;s planned, on the roadmap', false)
        ->assertSee('Where Maple was better')
        ->assertSee('Get started')
        ->assertSee(route('register'));
});

test('links each moving step to the docs', function () {
    $this->get(route('alternatives.show', 'maple'))
        ->assertOk()
        ->assertSee(route('laradocs.index') . '/users/kiosk/calendar-feeds#get-your-calendar-url', false)
        ->assertSee(route('laradocs.index') . '/users/recipes#import-from-a-website', false)
        ->assertSee(route('laradocs.index') . '/users/routines#create-a-routine-in-the-main-app', false);
});

test('describes the questions with faq structured data', function () {
    $this->get(route('alternatives.show', 'maple'))
        ->assertOk()
        ->assertSee('"@type":"FAQPage"', false)
        ->assertSee('"name":"Do I have to use AI?"', false)
        ->assertSee('"name":"What if SunnyHome shuts down too?"', false);
});

test('points signed in visitors to their dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('alternatives.show', 'maple'))
        ->assertOk()
        ->assertSee('Open your dashboard')
        ->assertSee(route('dashboard'));
});

test('returns not found for an app without a page', function () {
    $this->get('/alternatives/nope')->assertNotFound();
});
