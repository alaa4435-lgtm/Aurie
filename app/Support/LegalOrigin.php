<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Where the learner came from before opening Terms / Privacy / Contact, for the breadcrumb
 * ("Home / Privacy Policy", "Login / …", "Dashboard / …"). Links into the legal pages pass
 * ?from=<key>; only the keys below are accepted, anything else falls back to Home.
 */
class LegalOrigin
{
    /**
     * @var array<string, array{route: string, label: string}>
     */
    private const ORIGINS = [
        'home' => ['route' => 'welcome', 'label' => 'footer.home'],
        'login' => ['route' => 'login', 'label' => 'auth.login'],
        'register' => ['route' => 'register', 'label' => 'auth.register'],
        'dashboard' => ['route' => 'dashboard', 'label' => 'footer.dashboard'],
        'profile' => ['route' => 'profile.edit', 'label' => 'nav.profile'],
    ];

    public function __construct(public readonly string $key) {}

    public static function fromRequest(Request $request): self
    {
        $key = $request->query('from');

        return new self(is_string($key) && array_key_exists($key, self::ORIGINS) ? $key : 'home');
    }

    public function url(): string
    {
        return route(self::ORIGINS[$this->key]['route']);
    }

    public function label(): string
    {
        return __(self::ORIGINS[$this->key]['label']);
    }

    /**
     * The query to keep on links between the legal pages (none for the default, Home).
     *
     * @return array<string, string>
     */
    public function query(): array
    {
        return $this->key === 'home' ? [] : ['from' => $this->key];
    }
}
