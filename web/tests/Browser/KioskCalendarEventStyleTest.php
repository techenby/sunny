<?php

use App\Enums\Appearance;
use App\Enums\CalendarColor;
use App\Enums\CalendarEventStyle;
use App\Models\CalendarFeed;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

test('a stripe event keeps its feed color on the left edge', function (Appearance $appearance) {
    Storage::fake();

    $team = Team::factory()->create([
        'timezone' => 'America/Chicago',
        'screensaver_after' => 0,
        'return_home_after' => 0,
        'appearance' => $appearance,
        'calendar_event_style' => CalendarEventStyle::Stripe,
    ]);
    $user = User::factory()->memberOf($team)->create();
    CalendarFeed::factory()->for($team)->create(['url' => 'https://example.com/family.ics', 'color' => CalendarColor::Blue]);

    $today = CarbonImmutable::now('America/Chicago')->format('Ymd');

    Http::fake([
        'https://example.com/family.ics' => Http::response("BEGIN:VCALENDAR\nVERSION:2.0\nPRODID:-//Sunny//Tests//EN\nBEGIN:VEVENT\nUID:pizza\nDTSTAMP:20260501T120000Z\nDTSTART;TZID=America/Chicago:{$today}T180000\nSUMMARY:Pizza night\nEND:VEVENT\nEND:VCALENDAR"),
    ]);

    actingAs($user);

    visit(route('kiosk.calendar', ['format' => 'day'], absolute: false))
        ->assertNoJavaScriptErrors()
        ->waitForText('Pizza night')
        ->assertScript("getComputedStyle(document.querySelector('[data-event-style=\"stripe\"]')).borderLeftColor", 'rgb(37, 99, 235)');
})->with([Appearance::Light, Appearance::Dark]);
