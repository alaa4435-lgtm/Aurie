<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * The questions of the help sheet (the "?" icon). Everything comes from the User Guide's own steps (App\Support\UserGuide):
 * every section and every FAQ item has a 'topic', and this class only groups them and picks one picture per question.
 */
final class HelpSheet
{
    /** Topic chips after "All", in the order the questions are listed. */
    public const TOPICS = ['start', 'build', 'publish', 'account'];

    /** The steps whose picture the sheet shows, one per section; /guide shows them all. */
    public const PICTURES = [
        'account-form', 'project-new', 'lesson-turn', 'workspace-overview', 'mentor-explain',
        'publish-deploy', 'profile-certificate', 'arabic-choose', 'phone-projects',
    ];

    /**
     * @return Collection<int, array{topic: string, question: string, steps: list<array{text: string, picture: ?array<string, mixed>, legend: list<string>}>, note: ?string, answer: ?string}>
     */
    public static function items(): Collection
    {
        return UserGuide::sections()
            ->flatMap(fn (array $section): array => isset($section['faq'])
                ? array_map(fn (array $item): array => [
                    'topic' => $item['topic'],
                    'question' => $item['q'],
                    'steps' => [],
                    'note' => null,
                    'answer' => $item['a'],
                ], $section['faq'])
                : [[
                    'topic' => $section['topic'],
                    'question' => $section['question'],
                    'steps' => collect($section['steps'])->map(fn (array $step, string $key): array => [
                        'text' => $step['text'],
                        'picture' => in_array($key, self::PICTURES, true) ? $step['picture'] : null,
                        'legend' => $step['legend'] ?? [],
                    ])->values()->all(),
                    'note' => $section['note'] ?? null,
                    'answer' => null,
                ]])
            ->sortBy(fn (array $item): int|false => array_search($item['topic'], self::TOPICS, true))
            ->values();
    }
}
