<?php

use App\Enums\CalendarColor;
use App\Mcp\Tools\Calendar\CreateCalendarFeed;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Mcp\SunnyTestServer;

test('it creates a calendar feed for the current team', function () {
    Storage::fake();
    Http::fake(['https://example.com/crew.ics' => Http::response(file_get_contents(base_path('tests/Fixtures/ics/events.ics')))]);

    $user = User::factory()->create();

    SunnyTestServer::actingAs($user)
        ->tool(CreateCalendarFeed::class, [
            'name' => 'Crew Calendar',
            'url' => 'https://example.com/crew.ics',
            'color' => CalendarColor::Green->value,
        ])
        ->assertOk()
        ->assertSee('Calendar feed "Crew Calendar" created with ID');

    $this->assertDatabaseHas('calendar_feeds', [
        'team_id' => $user->currentTeam->id,
        'name' => 'Crew Calendar',
        'url' => 'https://example.com/crew.ics',
        'color' => CalendarColor::Green->value,
    ]);

    $feed = $user->currentTeam->calendarFeeds()->sole();

    Storage::assertExists($feed->icsPath());
    expect($feed->isFailing())->toBeFalse();
});

test('it saves a webcal link as https', function () {
    Storage::fake();
    Http::fake(['https://example.com/crew.ics' => Http::response(file_get_contents(base_path('tests/Fixtures/ics/events.ics')))]);

    $user = User::factory()->create();

    SunnyTestServer::actingAs($user)
        ->tool(CreateCalendarFeed::class, [
            'name' => 'Crew Calendar',
            'url' => 'webcal://example.com/crew.ics',
            'color' => CalendarColor::Green->value,
        ])
        ->assertOk();

    expect($user->currentTeam->calendarFeeds()->sole()->url)->toBe('https://example.com/crew.ics');
});

test('it requires a name, url, and color', function () {
    $user = User::factory()->create();

    SunnyTestServer::actingAs($user)
        ->tool(CreateCalendarFeed::class, [])
        ->assertHasErrors();

    expect($user->currentTeam->calendarFeeds()->count())->toBe(0);
});

test('it rejects a color that is not one of the calendar colors', function () {
    $user = User::factory()->create();

    SunnyTestServer::actingAs($user)
        ->tool(CreateCalendarFeed::class, [
            'name' => 'Crew Calendar',
            'url' => 'https://example.com/crew.ics',
            'color' => 'chartreuse',
        ])
        ->assertHasErrors(['The color must be one of:']);
});

test('it rejects an invalid url', function () {
    $user = User::factory()->create();

    SunnyTestServer::actingAs($user)
        ->tool(CreateCalendarFeed::class, [
            'name' => 'Crew Calendar',
            'url' => 'not-a-url',
            'color' => CalendarColor::Blue->value,
        ])
        ->assertHasErrors(['The url must be a valid http, https, webcal or webcals URL pointing to an ICS calendar file.']);
});
