/**
 * Commit message standards for the communal branches (main, staging).
 *
 * Enforced in CI by .github/workflows/commitlint.yml. Scopes are intentionally
 * free-form (see docs/developer-checklists.md "Commit Scopes").
 */
const SPANISH_STOPWORDS = new Set([
    'de', 'del', 'la', 'las', 'el', 'los', 'se', 'que', 'con', 'para', 'por', 'una', 'y',
]);

/**
 * Heuristic English-only check. Domain terms such as "paz y salvo" are common in
 * English messages, so the header is checked strictly (accented letters or two
 * Spanish function words) while the body only fails when it is mostly Spanish
 * (four or more function words). Trailers, `code spans` and 'quoted' or "quoted"
 * text are ignored, so Spanish UI labels and error messages can be quoted verbatim.
 * A quote must open after a non-letter, so apostrophes such as "don't" never pair.
 */
const spanishSignals = (text) => {
    const clean = text
        .replace(/`[^`]*`/g, ' ')
        .replace(/(^|[^\p{L}])(['"])[^'"]*\2(?!\p{L})/gu, '$1 ');
    const words = clean.toLowerCase().split(/[^\p{L}]+/u).filter((word) => SPANISH_STOPWORDS.has(word));

    return { accents: /[\u00C0-\u024F\u00BF\u00A1]/.test(clean), stopwords: words.length };
};

const looksNonEnglish = ({ header, body }) => {
    const headerSignals = spanishSignals(header ?? '');
    const bodyText = (body ?? '')
        .split('\n')
        .filter((line) => !/^[\w-]+: /.test(line))
        .join('\n');

    return headerSignals.accents || headerSignals.stopwords >= 2 || spanishSignals(bodyText).stopwords >= 4;
};

module.exports = {
    extends: ['@commitlint/config-conventional'],
    plugins: [
        {
            rules: {
                'no-ai-trailer': ({ raw }) => [
                    !/^co-authored-by:.*(claude|anthropic|copilot|openai)/im.test(raw),
                    'AI co-author trailers are not allowed on communal branches',
                ],
                'english-only': (parsed) => [
                    !looksNonEnglish(parsed),
                    'commit messages must be written in English',
                ],
            },
        },
    ],
    rules: {
        'type-enum': [
            2,
            'always',
            ['feat', 'fix', 'docs', 'style', 'refactor', 'perf', 'test', 'build', 'ci', 'chore', 'revert'],
        ],
        'scope-case': [2, 'always', 'lower-case'],
        'subject-empty': [2, 'never'],
        'subject-full-stop': [2, 'never', '.'],
        'subject-case': [2, 'never', ['sentence-case', 'start-case', 'pascal-case', 'upper-case']],
        'header-max-length': [2, 'always', 100],
        'body-leading-blank': [2, 'always'],
        'footer-leading-blank': [2, 'always'],
        'body-max-line-length': [0],
        'footer-max-line-length': [0],
        'no-ai-trailer': [2, 'always'],
        'english-only': [2, 'always'],
    },
};
