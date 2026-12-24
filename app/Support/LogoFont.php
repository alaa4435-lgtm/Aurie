<?php

namespace App\Support;

/**
 * The Aurie logo font (Pacifico, the same file the Aurie header loads) for the learner's brand name: .logo in the
 * portfolio Navbar, .brand in the Landing page Header.
 *
 * Learner pages run with an origin of their own (iframe sandbox="allow-scripts", or the header
 * "Content-Security-Policy: sandbox allow-scripts" on /site/{slug}), so a font file from another address would be a
 * blocked cross-origin request. The font is embedded instead, as a data: URL, and works in the preview, the
 * published site and an old deployment alike. It covers Latin letters only (unicode-range): an Arabic name falls
 * back to the page's normal sans-serif font.
 */
final class LogoFont
{
    public const FAMILY = 'Pacifico';

    /** The starter's body font, used after Pacifico: letters Pacifico does not have (Arabic) are written in it. */
    public const FALLBACK = 'system-ui, "Segoe UI", Arial, sans-serif';

    /** Marks the style block, so it is added to a page only once. */
    public const MARKER = 'data-aurie-logo-font';

    private const FILE = 'fonts/pacifico-latin.woff2';

    private const LATIN = 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD';

    private static ?string $style = null;

    /**
     * The <style> block: the embedded font face, the brand name always in it (!important, so the published site
     * matches the preview whatever the learner wrote), never underlined, and a brand link that is not blue (its
     * colour is the text colour around it, at zero specificity, so any colour the learner gives it wins).
     */
    public static function style(): string
    {
        return self::$style ??= '<style '.self::MARKER.'>'
            .'@font-face{font-family:"'.self::FAMILY.'";font-style:normal;font-weight:400;font-display:swap;'
            .'src:url(data:font/woff2;base64,'.base64_encode((string) file_get_contents(resource_path(self::FILE))).') format("woff2");'
            .'unicode-range:'.self::LATIN.';}'
            .'.logo,.brand{font-family:"'.self::FAMILY.'",'.self::FALLBACK.' !important;text-decoration:none !important;}'
            .':where(a.logo,a.brand){color:inherit;}'
            .'</style>';
    }
}
