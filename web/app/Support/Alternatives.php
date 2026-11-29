<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * @phpstan-type Mark 'yes'|'part'|'no'
 * @phpstan-type Row array{feature: string, them: array{mark: Mark, text: string}, us: array{mark: Mark, text: string}}
 * @phpstan-type Step array{title: string, body: string, tag: ?string, link: ?array{label: string, url: string}}
 * @phpstan-type Card array{icon: string, title: string, body: string, instead: string}
 * @phpstan-type Alternative array{
 *     slug: string,
 *     name: string,
 *     title: string,
 *     description: string,
 *     headline: string,
 *     lead: string,
 *     closing: ?string,
 *     move: array{eyebrow: string, heading: string, lead: string, note: string, steps: list<Step>},
 *     comparison: array{heading: string, as_of: string, everyday: list<Row>, gains: list<Row>, give_up: string},
 *     better: array{heading: string, lead: string, cards: list<Card>},
 *     note: array{heading: string, paragraphs: list<string>},
 *     faq: array<string, string>,
 *     final: array{heading: string, lead: string},
 * }
 */
final class Alternatives
{
    /** @return list<string> */
    public static function slugs(): array
    {
        return ['maple'];
    }

    /** @return Alternative|null */
    public static function find(string $slug): ?array
    {
        return match ($slug) {
            'maple' => self::maple(),
            default => null,
        };
    }

    /** @return Alternative */
    private static function maple(): array
    {
        return [
            'slug' => 'maple',
            'name' => 'Maple',
            'title' => __('A Maple alternative for your family'),
            'description' => __('Maple closes on December 31, 2026. SunnyHome is a free, open-source home for your family\'s calendars, lists, recipes and chores. Here\'s how it compares and how to move over.'),
            'headline' => __('A new home for your family\'s plans'),
            'lead' => __('Shared calendars, lists, recipes and chores in one place, for the whole family. Free for every household, no ads, and open source.'),
            'closing' => __('Maple closes on December 31, 2026. After that, accounts close and all data is deleted permanently, so anything you want to keep needs a new home first.'),
            'move' => [
                'eyebrow' => __('Switching from Maple'),
                'heading' => __('Move your family over before December 31'),
                'lead' => __('Most families can be set up in an afternoon. Start with whatever you\'d miss most.'),
                'note' => __('Maple hasn\'t published an export tool, so there\'s no one-click import. Here\'s what carries over on its own and what needs copying by hand.'),
                'steps' => [
                    [
                        'title' => __('Create your household'),
                        'body' => __('Sign up, name your household, and invite the rest of the family. Everyone gets their own login.'),
                        'tag' => null,
                        'link' => ['label' => __('Get started'), 'url' => route('register')],
                    ],
                    [
                        'title' => __('Subscribe to your calendars'),
                        'body' => __('Events from Google, Apple or Outlook are still in those calendars. Add each one\'s iCal link and they show up side by side.'),
                        'tag' => __('Nothing to copy'),
                        'link' => self::docsLink(__('Find your iCal link'), 'users/kiosk/calendar-feeds#get-your-calendar-url'),
                    ],
                    [
                        'title' => __('Bring recipes back by link'),
                        'body' => __('Copy each recipe\'s original web link from Maple and paste it into the recipe import. Ingredients and steps come with it.'),
                        'tag' => __('A link at a time'),
                        'link' => self::docsLink(__('How recipe import works'), 'users/recipes#import-from-a-website'),
                    ],
                    [
                        'title' => __('Copy what only lived in Maple'),
                        'body' => __('Events, lists, tasks and meal plans that were only in Maple need copying by hand. Chores work well as routines.'),
                        'tag' => __('By hand'),
                        'link' => self::docsLink(__('Set up a routine'), 'users/routines#create-a-routine-in-the-main-app'),
                    ],
                ],
            ],
            'comparison' => [
                'heading' => __('Maple and SunnyHome, feature by feature'),
                'as_of' => __('As of December 2026'),
                'everyday' => [
                    self::row(__('Price'), 'yes', __('Free, plus a Maple+ subscription for more features'), 'yes', __('Free for every household, paid for by sponsors')),
                    self::row(__('Shared calendar'), 'yes', __('Two-way sync with Google, Apple, Outlook and TeamSnap'), 'part', __('Shows Google, Proton or any iCal feed side by side. Read-only')),
                    self::row(__('Email to events'), 'yes', __('An AI that turns emails into events and to-dos, plus a shared family inbox'), 'part', __('No inbox. You can connect your own AI assistant, like Claude, to add things to lists, recipes and routines. Optional, and off unless you connect it')),
                    self::row(__('Shopping and to-do lists'), 'yes', __('Shopping and to-do lists'), 'yes', __('Shopping, to-do and wish lists')),
                    self::row(__('Recipes'), 'yes', __('Import from websites'), 'yes', __('Import from websites, remix into your own version, share a link')),
                    self::row(__('Meal planning'), 'yes', __('Meal plans, with Instacart ordering'), 'no', __('Not built yet. It\'s planned, on the roadmap')),
                    self::row(__('Chores'), 'yes', __('Tasks and a chore tracker'), 'yes', __('Routines and chore charts that reset daily, on chosen weekdays or monthly')),
                    self::row(__('Apps'), 'yes', __('iPhone, Android and web'), 'part', __('Web, iPhone and a wall kiosk. Android is coming')),
                ],
                'gains' => [
                    self::row(__('Home inventory with QR labels'), 'no', __('No'), 'yes', __('Map rooms and bins, print QR labels, find anything')),
                    self::row(__('Wall display on a spare tablet'), 'no', __('No'), 'yes', __('Turn a spare tablet into a family kiosk')),
                    self::row(__('Open source and self-hostable'), 'no', __('No'), 'yes', __('MIT licensed. Run your own copy if you like')),
                ],
                'give_up' => __('email to events and a family inbox, two-way calendar sync, and meal planning with groceries.'),
            ],
            'better' => [
                'heading' => __('Where Maple was better'),
                'lead' => __('Maple did some things SunnyHome doesn\'t. If these were the reason your family used it, you should know before you switch.'),
                'cards' => [
                    [
                        'icon' => 'envelope-open',
                        'title' => __('Email to events, and a family inbox'),
                        'body' => __('Maple\'s AI read school and club emails and turned them into events and to-dos, with a shared inbox for the whole family.'),
                        'instead' => __('no inbox. If you\'d like, you can connect your own AI assistant, like Claude, to add things for you. It\'s optional and off by default.'),
                    ],
                    [
                        'icon' => 'arrows-right-left',
                        'title' => __('Two-way calendar sync'),
                        'body' => __('Maple could add and edit events in Google, Apple and Outlook calendars, and it synced with TeamSnap for sports schedules.'),
                        'instead' => __('calendars are read-only. Add events where they live, and they show up here.'),
                    ],
                    [
                        'icon' => 'shopping-cart',
                        'title' => __('Meal planning tied to groceries'),
                        'body' => __('Plan the week\'s dinners in Maple and the ingredients went straight to a grocery list, with Instacart ordering.'),
                        'instead' => __('recipes and shopping lists, but no meal planner yet.'),
                    ],
                ],
            ],
            'note' => [
                'heading' => __('I know how much is in there'),
                'paragraphs' => [
                    __('I built SunnyHome for my own family, and we still use it every day: my partner\'s morning routine, my dad\'s garage, what\'s for dinner. So I know what it means when the app holding all of that goes away. Years of birthdays, lists and recipes don\'t feel like "data" when they\'re yours.'),
                    __('If you\'re moving from Maple, I\'d love to help. If something your family relied on is missing, open an issue and tell me about it. That\'s how most of SunnyHome got built.'),
                ],
            ],
            'faq' => self::faq(__('What if SunnyHome shuts down too?')),
            'final' => [
                'heading' => __('Give your family\'s plans a new home'),
                'lead' => __('Set up your household in a minute, then invite everyone else. Plenty of time before December 31.'),
            ],
        ];
    }

    /** @return array<string, string> */
    private static function faq(string $shutDownQuestion): array
    {
        return [
            __('Is it really free?') => __('Yes, for every household, with no paid tier and no feature held back. SunnyHome is paid for by sponsors, a bit like public radio. You can see exactly what it costs to run on the Costs page.'),
            __('Can my whole family use it?') => __('Yes. Invite everyone in your household, each with their own login. If you help run more than one home, you can switch between households.'),
            __('Is my data safe? Do you sell it?') => __('Your data is never sold, and there are no ads. Because the code is open, you can read exactly how your family\'s information is stored and handled.'),
            __('Do I have to use AI?') => __('No. SunnyHome works fully without AI, and nothing in your household is sent to an AI company. Connecting an assistant like Claude is something you choose to do, and you can disconnect it any time. The only built-in smart feature is on iPhone: when you add many things at once by photo, it can suggest names using Apple\'s on-device model. It\'s off unless you turn it on, photos stay on your iPhone for identification, and you can change any name.'),
            $shutDownQuestion => __('It\'s open source under the MIT license, so you can always run your own copy on your own server. Your family\'s plans don\'t depend on one company staying around.'),
        ];
    }

    /**
     * @param  Mark  $theirMark
     * @param  Mark  $ourMark
     * @return Row
     */
    private static function row(string $feature, string $theirMark, string $theirs, string $ourMark, string $ours): array
    {
        return [
            'feature' => $feature,
            'them' => ['mark' => $theirMark, 'text' => $theirs],
            'us' => ['mark' => $ourMark, 'text' => $ours],
        ];
    }

    /** @return array{label: string, url: string}|null */
    private static function docsLink(string $label, string $path): ?array
    {
        if (! Route::has('laradocs.index')) {
            return null;
        }

        return ['label' => $label, 'url' => route('laradocs.index') . '/' . $path];
    }
}
