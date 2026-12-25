// The workspace's Monaco theme ("aurie-dusk") and calm, beginner-friendly editor options.
// Colours are read from the CSS variables in public/css/code-theme.css, so the workspace
// and the guide's code always use the same palette.

export const THEME = 'aurie-dusk';

const color = (name) => getComputedStyle(document.documentElement).getPropertyValue(`--code-${name}`).trim();
const bare = (hex) => hex.replace('#', '');

export function defineAurieTheme(monaco) {
    const c = Object.fromEntries(
        ['bg', 'text', 'tag', 'attr', 'string', 'property', 'number', 'keyword', 'function', 'comment', 'punct', 'line', 'selection', 'selection-soft', 'gutter']
            .map((name) => [name, color(name) || '#888888']),
    );

    monaco.editor.defineTheme(THEME, {
        base: 'vs-dark',
        inherit: true,
        rules: [
            { token: '', foreground: bare(c.text) },
            { token: 'comment', foreground: bare(c.comment) },
            { token: 'delimiter', foreground: bare(c.punct) },
            { token: 'metatag', foreground: bare(c.keyword) },
            // HTML
            { token: 'tag', foreground: bare(c.tag) },
            { token: 'attribute.name', foreground: bare(c.attr) },
            { token: 'attribute.value', foreground: bare(c.string) },
            // CSS (selectors use "tag", properties "attribute.name")
            { token: 'attribute.name.css', foreground: bare(c.property) },
            { token: 'attribute.value.css', foreground: bare(c.text) },
            { token: 'attribute.value.number.css', foreground: bare(c.number) },
            { token: 'attribute.value.unit.css', foreground: bare(c.number) },
            { token: 'attribute.value.hex.css', foreground: bare(c.number) },
            { token: 'keyword.css', foreground: bare(c.keyword) },
            // JavaScript
            { token: 'keyword', foreground: bare(c.keyword) },
            { token: 'string', foreground: bare(c.string) },
            { token: 'number', foreground: bare(c.number) },
            { token: 'identifier', foreground: bare(c.text) },
            { token: 'type.identifier', foreground: bare(c.function) },
            { token: 'regexp', foreground: bare(c.string) },
        ],
        colors: {
            'editor.background': c.bg,
            'editor.foreground': c.text,
            'editor.lineHighlightBackground': c.line,
            'editor.lineHighlightBorder': c.line,
            // See-through selections (colours with alpha) and no selection foreground: the code keeps its colours
            'editor.selectionBackground': c.selection,
            'editor.inactiveSelectionBackground': c['selection-soft'],
            'editor.selectionHighlightBackground': c['selection-soft'],
            'editorCursor.foreground': c.attr,
            'editorLineNumber.foreground': c.gutter,
            'editorLineNumber.activeForeground': c.attr,
            'editorIndentGuide.background1': '#FFFFFF10',
            'editorIndentGuide.activeBackground1': '#FFFFFF22',
            'editorWhitespace.foreground': '#FFFFFF14',
            'editorBracketMatch.background': '#FFFFFF14',
            'editorBracketMatch.border': '#FFFFFF00',
            'editorWidget.background': '#341C3A',
            'editorSuggestWidget.background': '#341C3A',
            'editorSuggestWidget.border': '#4A2D50',
            'editorSuggestWidget.selectedBackground': '#502D55',
            'editorHoverWidget.background': '#341C3A',
            'editorHoverWidget.border': '#4A2D50',
            'scrollbarSlider.background': '#FFFFFF14',
            'scrollbarSlider.hoverBackground': '#FFFFFF22',
            'focusBorder': '#00000000',
        },
    });
}

/** Quiet editor: no minimap, rulers, lightbulbs, folding or sticky headers; roomy lines. */
export const CALM_OPTIONS = {
    theme: THEME,
    // Arabic letters (not in JetBrains Mono) are drawn in Tajawal, the Arabic font the learner pages already load
    fontFamily: "'JetBrains Mono', 'Tajawal', ui-monospace, Menlo, Consolas, monospace",
    fontLigatures: false,
    fontSize: 15,
    lineHeight: 26,
    padding: { top: 16, bottom: 16 },
    tabSize: 2,
    insertSpaces: true,
    detectIndentation: false,
    // No automatic indenting while typing: each new line starts where the learner puts it (no "staircase")
    autoIndent: 'none',
    formatOnType: false,
    formatOnPaste: false,
    wordWrap: 'on',
    // Arabic letters are not as wide as the code font: measure lines in the page instead of counting characters,
    // so long Arabic lines wrap at the right place and the cursor sits on the letter it belongs to
    wrappingStrategy: 'advanced',
    disableMonospaceOptimizations: true,
    // Arabic letters are normal text here: never boxed as "ambiguous" or "unusual" characters
    unicodeHighlight: { ambiguousCharacters: true, invisibleCharacters: true, nonBasicASCII: false, allowedLocales: { _os: true, _vscode: true, ar: true } },
    automaticLayout: true,
    scrollBeyondLastLine: false,
    minimap: { enabled: false },
    stickyScroll: { enabled: false },
    folding: false,
    glyphMargin: false,
    lineNumbersMinChars: 3,
    lineDecorationsWidth: 12,
    overviewRulerLanes: 0,
    overviewRulerBorder: false,
    hideCursorInOverviewRuler: true,
    renderLineHighlight: 'line',
    occurrencesHighlight: 'off',
    selectionHighlight: false,
    lightbulb: { enabled: 'off' },
    guides: { indentation: true, bracketPairs: false },
    bracketPairColorization: { enabled: false },
    matchBrackets: 'near',
    cursorBlinking: 'smooth',
    cursorSmoothCaretAnimation: 'off',
    smoothScrolling: true,
    scrollbar: { verticalScrollbarSize: 10, horizontalScrollbarSize: 10, useShadows: false },
    // Tag and bracket help stays on: it saves beginners from unclosed tags
    autoClosingBrackets: 'always',
    autoClosingQuotes: 'always',
    quickSuggestionsDelay: 400,
    parameterHints: { enabled: false },
};

/** Monaco measures the fonts once: wait for JetBrains Mono (and Tajawal for Arabic) so the cursor lines up. */
export function fontReady() {
    if (!document.fonts?.load) {
        return Promise.resolve();
    }

    return Promise.race([
        // Tajawal only loads when a page asks for Arabic letters: ask now, so Arabic in the code is measured right
        Promise.all([document.fonts.load("15px 'JetBrains Mono'"), document.fonts.load("15px 'Tajawal'", 'ب')]),
        new Promise((resolve) => setTimeout(resolve, 2000)),
    ]).catch(() => {});
}
