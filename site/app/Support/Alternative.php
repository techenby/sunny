<?php

declare(strict_types=1);

namespace App\Support;

use Statamic\Contracts\Entries\Entry;

/**
 * @phpstan-type Mark 'yes'|'part'|'no'
 * @phpstan-type Row array{feature: string, them: array{mark: Mark, text: string}, us: array{mark: Mark, text: string}}
 * @phpstan-type Step array{title: string, body: string, tag: ?string, link: ?array{label: string, url: string}}
 * @phpstan-type Card array{icon: string, title: string, body: string, instead: string}
 * @phpstan-type Page array{
 *     name: string,
 *     title: string,
 *     description: ?string,
 *     headline: string,
 *     lead: string,
 *     closing: ?string,
 *     move: array{eyebrow: ?string, heading: ?string, lead: ?string, note: ?string, steps: list<Step>},
 *     comparison: array{heading: ?string, as_of: ?string, everyday: list<Row>, gains: list<Row>, give_up: ?string},
 *     better: array{heading: ?string, lead: ?string, cards: list<Card>},
 *     note: array{heading: ?string, paragraphs: list<string>},
 *     faq: array<string, string>,
 *     final: array{heading: ?string, lead: ?string},
 * }
 */
final class Alternative
{
    /** @return Page */
    public static function page(Entry $entry): array
    {
        return [
            'name' => $entry->get('name'),
            'title' => $entry->get('title'),
            'description' => $entry->get('description'),
            'headline' => $entry->get('headline'),
            'lead' => $entry->get('lead'),
            'closing' => $entry->get('closing'),
            'move' => [
                'eyebrow' => $entry->get('move_eyebrow'),
                'heading' => $entry->get('move_heading'),
                'lead' => $entry->get('move_lead'),
                'note' => $entry->get('move_note'),
                'steps' => array_map(fn (array $step): array => [
                    'title' => $step['title'],
                    'body' => $step['body'],
                    'tag' => $step['tag'] ?? null,
                    'link' => filled($step['link_url'] ?? null) ? [
                        'label' => $step['link_label'] ?? $step['link_url'],
                        'url' => SunnyApp::resolve($step['link_url']),
                    ] : null,
                ], $entry->get('move_steps', [])),
            ],
            'comparison' => [
                'heading' => $entry->get('comparison_heading'),
                'as_of' => $entry->get('comparison_as_of'),
                'everyday' => self::rows($entry->get('comparison_everyday', [])),
                'gains' => self::rows($entry->get('comparison_gains', [])),
                'give_up' => $entry->get('comparison_give_up'),
            ],
            'better' => [
                'heading' => $entry->get('better_heading'),
                'lead' => $entry->get('better_lead'),
                'cards' => array_map(fn (array $card): array => [
                    'icon' => $card['icon'] ?? 'sparkles',
                    'title' => $card['title'] ?? '',
                    'body' => $card['body'] ?? '',
                    'instead' => $card['instead'] ?? '',
                ], $entry->get('better_cards', [])),
            ],
            'note' => [
                'heading' => $entry->get('note_heading'),
                'paragraphs' => $entry->get('note_paragraphs', []),
            ],
            'faq' => collect($entry->get('faq', []))->mapWithKeys(fn (array $item): array => [$item['question'] => $item['answer']])->all(),
            'final' => [
                'heading' => $entry->get('final_heading'),
                'lead' => $entry->get('final_lead'),
            ],
        ];
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @return list<Row>
     */
    private static function rows(array $rows): array
    {
        return array_map(fn (array $row): array => [
            'feature' => $row['feature'],
            'them' => ['mark' => $row['them_mark'] ?? 'no', 'text' => $row['them_text'] ?? ''],
            'us' => ['mark' => $row['us_mark'] ?? 'no', 'text' => $row['us_text'] ?? ''],
        ], $rows);
    }

    /** @return array<string, mixed> */
    public static function faqSchema(array $faq): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($faq)->map(fn (string $answer, string $question): array => [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
            ])->values()->all(),
        ];
    }
}
