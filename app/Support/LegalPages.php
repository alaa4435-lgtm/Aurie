<?php

namespace App\Support;

/**
 * The three legal pages (Terms / Privacy / Contact) in one list: the hero tab nav, the slim sticky bar
 * and the speculation rules all read it, so their links (and the ?from= origin) always match.
 */
class LegalPages
{
    /**
     * @var list<array{route: string, label: string, icon: string}>
     */
    private const PAGES = [
        ['route' => 'terms', 'label' => 'terms.terms_title', 'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>'],
        ['route' => 'privacy', 'label' => 'privacy.privacy_title', 'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>'],
        ['route' => 'contact', 'label' => 'contact.contact_title', 'icon' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/>'],
    ];

    /**
     * Every page with its URL (keeping the origin), label, icon and whether it is the current page.
     *
     * @return list<array{route: string, url: string, label: string, icon: string, current: bool}>
     */
    public static function tabs(LegalOrigin $origin): array
    {
        return array_map(fn (array $page): array => [
            'route' => $page['route'],
            'url' => route($page['route'], $origin->query()),
            'label' => __($page['label']),
            'icon' => $page['icon'],
            'current' => request()->routeIs($page['route']),
        ], self::PAGES);
    }

    /**
     * The URLs of the two other legal pages: what the speculation rules may prerender.
     *
     * @return list<string>
     */
    public static function otherUrls(LegalOrigin $origin): array
    {
        return array_values(array_map(
            fn (array $tab): string => $tab['url'],
            array_filter(self::tabs($origin), fn (array $tab): bool => ! $tab['current']),
        ));
    }
}
