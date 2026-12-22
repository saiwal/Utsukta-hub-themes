<?php
// packages/spa-core/php/Api/Handlers/Help.php
namespace Utsukta\SpaCore\Api\Handlers;

use Utsukta\SpaCore\Api\Response;
use Michelf\MarkdownExtra;

class Help {
    /** Folder slug → translated label, from the language root's sections.json. */
    private array $dirLabels = [];

    // Absolute path to src/docs/ inside the theme
    private function docsBase(): string {
        // Relative to CWD (/var/www/html/core) — same convention as core Help module
        return 'view/theme/solidified/docs';
    }

    // ── dispatch ──────────────────────────────────────────────────────────────

    public function get(): void {
        $action = \App::$argv[2] ?? null;

        match ($action) {
            'nav'    => $this->handleNav(),
            'topic'  => $this->handleTopic(),
            'search' => $this->handleSearch(),
            default  => Response::error(400, 'Missing action: /spa/help/nav, /spa/help/topic or /spa/help/search'),
        };
    }

    // ── nav tree ──────────────────────────────────────────────────────────────
    // GET /spa/help/nav?section=user&lang=en

    private function handleNav(): void {
        $section = $this->slugParam('section', 'user');
        $lang    = $this->slugParam('lang',    'en');

        $base = $this->docsBase() . '/' . $section . '/' . $lang;

        if (!is_dir($base)) {
            // Try to find any available lang for this section
            $base = $this->findAnyLangBase($section);
            if (!$base) {
                Response::error(404, "No docs found for section '{$section}'");
            }
        }

        // Group folders (1-getting-around…) have no title of their own; a
        // language root may name them in sections.json, else the slug is used.
        $map = @json_decode((string) @file_get_contents($base . '/sections.json'), true);
        $this->dirLabels = is_array($map) ? $map : [];

        $tree  = $this->buildTree($base, $base, $section, $lang);
        $langs = $this->availableLangs($section);

        Response::send([
            'tree'    => $tree,
            'langs'   => $langs,
            'section' => $section,
            'lang'    => $lang,
        ]);
    }

    // ── topic content ─────────────────────────────────────────────────────────
    // GET /spa/help/topic?section=user&lang=en&topic=network

    private function handleTopic(): void {
        $section = $this->slugParam('section', 'user');
        $lang    = $this->slugParam('lang',    'en');
        $topic   = trim($this->param('topic', ''), '/');
        $wantRaw = $this->param('format', 'html') === 'raw';

        // Sanitise topic path — only safe chars
        $topic = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $topic);

        $base = $this->docsBase() . '/' . $section . '/' . $lang;

        // Fallback lang if requested one doesn't exist
        if (!is_dir($base)) {
            $fallbackBase = $this->findAnyLangBase($section);
            if (!$fallbackBase) {
                Response::error(404, "No docs found for section '{$section}'");
            }
            $base = $fallbackBase;
        }

        // Unknown topic falls back to the section root.
        $file = $this->resolveFile($base, $topic)
            ?? (file_exists($base . '/index.md') ? $base . '/index.md' : null);

        if (!$file) {
            Response::error(404, "Topic not found: {$topic}");
        }

        $raw = file_get_contents($file);

        // Asset base for relative image srcs: the directory holding the resolved file.
        // e.g. file = view/theme/solidified/docs/user/en/2-social/hq.md
        //   → topicDir = 2-social → assetBase = /view/theme/solidified/docs/user/en/2-social/
        $fileDir    = dirname($file);                     // absolute-ish (relative to CWD)
        $docsRoot   = $this->docsBase() . '/' . $section . '/' . $lang;
        $topicDir   = ltrim(substr($fileDir, strlen($docsRoot)), '/');
        $assetBase  = '/view/theme/solidified/docs/' . $section . '/' . $lang
                      . ($topicDir ? '/' . $topicDir : '') . '/';

        if ($wantRaw) {
            // Help mode asks by bare page name ("hq"), so it can't know the
            // file's folder — make markdown image paths absolute here.
            $raw = preg_replace(
                '/(!\[[^\]]*\]\()(?!https?:\/\/|data:|\/)([^)\s]+)/',
                '$1' . $assetBase . '$2',
                $raw
            );
            Response::send([
                'content' => $raw,
                'title'   => $this->extractTitle($raw),
                'topic'   => $topic,
                'section' => $section,
                'lang'    => $lang,
                'langs'   => $this->availableLangs($section),
            ]);
        }

        $html = MarkdownExtra::defaultTransform($raw);

        // Replace src="relative/path" that don't start with http/https/data/or /
        $html = preg_replace_callback(
            '/(<img\s[^>]*src=")(?!https?:\/\/|data:|\/)(.*?)(")/i',
            fn($m) => $m[1] . $assetBase . $m[2] . $m[3],
            $html
        );

        // Rewrite relative doc links (e.g. "./hq", "hq.md", "connections.md")
        // to absolute SPA help routes, so they resolve against the app's URL
        // scheme (/help/:section/:topic) instead of the browser's current
        // location. Leaves absolute/external/anchor/mailto/tel links alone.
        $html = preg_replace_callback(
            '/(<a\s[^>]*href=")(?!https?:\/\/|mailto:|tel:|#|\/)(.*?)(")/i',
            function ($m) use ($section, $topicDir, $base) {
                $target = $m[2];

                $fragment = '';
                $hashPos  = strpos($target, '#');
                if ($hashPos !== false) {
                    $fragment = substr($target, $hashPos);
                    $target   = substr($target, 0, $hashPos);
                }

                $target = preg_replace('#^\./#', '', $target);
                $target = preg_replace('/\.md$/', '', $target);

                $path = $topicDir !== '' ? $topicDir . '/' . $target : $target;
                // Pages link each other by bare name; point at the real folder.
                $found = $target === '' ? null : $this->resolveFile($base, $path);
                if ($found) $path = $this->fileToTopic($base, $found);
                $href = '/help/' . $section . ($path !== '' ? '/' . $path : '') . $fragment;

                return $m[1] . $href . $m[3];
            },
            $html
        );

        // Extract plain-text title from first # heading
        $title = $this->extractTitle($raw);

        $langs = $this->availableLangs($section);

        Response::send([
            'html'    => $html,
            'title'   => $title,
            'topic'   => $topic,
            'section' => $section,
            'lang'    => $lang,
            'langs'   => $langs,
        ]);
    }

    // ── search ────────────────────────────────────────────────────────────────
    // GET /spa/help/search?section=user&lang=en&term=federation
    // (`term`, not `q`: Hubzilla routes on $_GET['q'], so a `q` request never
    // reaches this handler; read as a fallback only.)

    private function handleSearch(): void {
        $section = $this->slugParam('section', 'user');
        $lang    = $this->slugParam('lang',    'en');
        $q       = trim($this->param('term', $this->param('q', '')));

        if ($q === '') {
            Response::send(['results' => [], 'query' => $q, 'section' => $section, 'lang' => $lang]);
        }

        $base = $this->docsBase() . '/' . $section . '/' . $lang;
        if (!is_dir($base)) {
            $base = $this->findAnyLangBase($section);
            if (!$base) {
                Response::error(404, "No docs found for section '{$section}'");
            }
        }

        $results = $this->searchTree($base, $base, $q);
        usort($results, fn($a, $b) => (stripos($b['title'], $q) !== false) <=> (stripos($a['title'], $q) !== false));
        $results = array_slice($results, 0, 30);

        Response::send([
            'results' => $results,
            'query'   => $q,
            'section' => $section,
            'lang'    => $lang,
        ]);
    }

    private function searchTree(string $dir, string $base, string $q): array {
        $results = [];
        foreach (scandir($dir) as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            $full = $dir . '/' . $entry;

            if (is_dir($full)) {
                $results = array_merge($results, $this->searchTree($full, $base, $q));
                continue;
            }
            if (!str_ends_with($entry, '.md')) continue;

            $raw = file_get_contents($full);
            if (stripos($raw, $q) === false) continue;

            $title = $this->extractTitle($raw) ?: $this->slugToLabel(pathinfo($entry, PATHINFO_FILENAME));

            // Mirror handleTopic's path resolution: index.md resolves to its
            // containing dir, standalone files resolve to dir/filename.
            $relDir = ltrim(substr($dir, strlen($base)), '/');
            $topic  = $entry === 'index.md'
                ? $relDir
                : ($relDir !== '' ? $relDir . '/' . pathinfo($entry, PATHINFO_FILENAME) : pathinfo($entry, PATHINFO_FILENAME));

            $results[] = [
                'path'    => $topic,
                'title'   => $title,
                'snippet' => $this->makeSnippet($raw, $q),
            ];
        }
        return $results;
    }

    private function makeSnippet(string $text, string $q, int $radius = 80): string {
        $plain = preg_replace('/[#*_`>\[\]]/', '', $text);
        $plain = preg_replace('/\s+/', ' ', trim($plain));
        $pos = stripos($plain, $q);
        if ($pos === false) return mb_substr($plain, 0, 160);
        $start = max(0, $pos - $radius);
        $snippet = mb_substr($plain, $start, $radius * 2 + mb_strlen($q));
        return ($start > 0 ? '…' : '') . trim($snippet) . '…';
    }

    // ── tree builder ──────────────────────────────────────────────────────────

    /**
     * Recursively scan $dir and return a tree of nav nodes.
     * Each node: { slug, label, path, hasContent, children[] }
     * `path` is the full topic slug relative to lang root, e.g. "network/advanced"
     */
    private function buildTree(string $dir, string $base, string $section, string $lang): array {
        $nodes = [];

        foreach (scandir($dir) as $entry) {
            if ($entry === '.' || $entry === '..') continue;

            $full    = $dir . '/' . $entry;
            $relPath = ltrim(substr($full, strlen($base)), '/');

            if (is_dir($full)) {
                $hasContent = file_exists($full . '/index.md');
                $children   = $this->buildTree($full, $base, $section, $lang);

                // Only include dirs that have content somewhere in the subtree
                if (!$hasContent && empty($children)) continue;

                $nodes[] = [
                    'slug'       => $entry,
                    'label'      => $this->dirLabels[$entry] ?? $this->slugToLabel($entry),
                    'path'       => $relPath,
                    'hasContent' => $hasContent,
                    'children'   => $children,
                ];
            } elseif ($entry !== 'index.md' && str_ends_with($entry, '.md')) {
                // Standalone .md file (not index)
                $slug    = pathinfo($entry, PATHINFO_FILENAME);
                $raw     = file_get_contents($full);
                $label   = $this->extractTitle($raw) ?: $this->slugToLabel($slug);
                $nodes[] = [
                    'slug'       => $slug,
                    'label'      => $label,
                    'path'       => pathinfo($relPath, PATHINFO_DIRNAME) . '/' . $slug,
                    'hasContent' => true,
                    'children'   => [],
                ];
            }
        }

        // Sort: dirs first, then files, both alphabetically
        usort($nodes, fn($a, $b) =>
            (!empty($a['children']) <=> !empty($b['children'])) * -1
            ?: strcmp($a['slug'], $b['slug'])
        );

        return $nodes;
    }

    // ── helpers ───────────────────────────────────────────────────────────────

    private function param(string $key, string $default = ''): string {
        return isset($_GET[$key]) ? trim($_GET[$key]) : $default;
    }

    // Section/lang become filesystem path segments, so restrict them to a safe
    // slug charset. This blocks path traversal (e.g. section=../../..) — unlike
    // `topic`, these were previously used raw. Empty/invalid input falls back.
    private function slugParam(string $key, string $default): string {
        $val = $this->param($key, $default);
        $val = preg_replace('/[^a-zA-Z0-9_\-]/', '', $val);
        return $val !== '' ? $val : $default;
    }

    private function availableLangs(string $section): array {
        $base = $this->docsBase() . '/' . $section;
        if (!is_dir($base)) return [];
        $langs = [];
        foreach (scandir($base) as $entry) {
            if ($entry !== '.' && $entry !== '..' && is_dir($base . '/' . $entry)) {
                $langs[] = $entry;
            }
        }
        return $langs;
    }

    private function findAnyLangBase(string $section): ?string {
        $langs = $this->availableLangs($section);
        if (empty($langs)) return null;
        // Prefer 'en', then first available
        $lang = in_array('en', $langs) ? 'en' : $langs[0];
        return $this->docsBase() . '/' . $section . '/' . $lang;
    }

    // "2-social" → "Social": the number only orders the sidebar groups.
    private function slugToLabel(string $slug): string {
        return ucwords(str_replace(['-', '_'], ' ', preg_replace('/^\d+-/', '', $slug)));
    }

    /**
     * {topic}/index.md, then {topic}.md, then {name}.md in any group folder —
     * so help mode ("hq"), old flat URLs and bare-name cross-links still find
     * a page after it moved into e.g. 2-social/.
     */
    private function resolveFile(string $base, string $topic): ?string {
        foreach ([$base . '/' . $topic . '/index.md', $base . '/' . $topic . '.md'] as $c) {
            if (file_exists($c)) return $c;
        }
        $name = basename($topic);
        if ($name === '' || $name === 'index') return null;
        return glob($base . '/*/' . $name . '.md')[0] ?? null;
    }

    private function fileToTopic(string $base, string $file): string {
        $rel = ltrim(substr($file, strlen($base)), '/');
        return preg_replace('#(/?index)?\.md$#', '', $rel);
    }

    private function extractTitle(string $markdown): string {
        if (preg_match('/^#\s+(.+)$/m', $markdown, $m)) {
            return trim($m[1]);
        }
        return '';
    }
}
