<?php
namespace Utsukta\SpaCore\Api\Handlers;

use Utsukta\SpaCore\Api\Response;

/**
 * One list of a channel's own content, mixed types sorted together: the
 * "Content list" widget and the lists inside webpages. Same rules and item
 * shape as Topics, but it works with the Graph switched off.
 *
 *   GET /spa/contentlist/:nick?types=article,card&topic=&order=&limit=
 *       order: new | old | title | upcoming (events alone)
 *       → { items: [], more: url|null }
 *   GET /spa/contentlist/:nick?names=1 → { names: [] }, for the settings form
 */
class ContentList extends Topics
{
    protected const NEEDS_GRAPH = false;
    private const MAX = 20;

    public function get(): void
    {
        $this->open();
        $may = array_values(array_diff($this->types(), ['note']));
        if (!empty($_GET['names'])) {
            Response::send(['names' => array_column($this->terms($may), 'name')]);
        }
        $types = array_values(array_intersect($may, explode(',', (string) ($_GET['types'] ?? ''))));
        $limit = min(self::MAX, max(1, intval($_GET['limit'] ?? 5)));
        $topic = self::clean($_GET['topic'] ?? '');
        $items = $this->mixed($types, $topic, (string) ($_GET['order'] ?? ''), $limit + 1);
        Response::send([
            'items' => array_slice($items, 0, $limit),
            'more'  => count($items) > $limit ? $this->more($types, $topic) : null,
        ]);
    }

    public function post(): void
    {
        Response::error(405, 'Method not allowed');
    }

    private function mixed(array $types, string $topic, string $order, int $limit): array
    {
        if (!in_array($order, ['old', 'title'], true) && !($order === 'upcoming' && $types === ['event'])) {
            $order = 'new';
        }
        $items = [];
        foreach ($types as $t) {
            array_push($items, ...$this->items($t, $topic, $limit, $order));
        }
        if (count($types) > 1) {
            usort($items, match ($order) {
                'old'   => fn($a, $b) => strcmp($a['created'], $b['created']),
                'title' => fn($a, $b) => $b['titled'] <=> $a['titled'] ?: strcmp(mb_strtolower($a['title']), mb_strtolower($b['title'])),
                default => fn($a, $b) => strcmp($b['created'], $a['created']),
            });
        }
        return array_slice($items, 0, $limit);
    }

    /** Where the whole list is: the topic's page, or the type's own. */
    private function more(array $types, string $topic): ?string
    {
        $nick = $this->channel['channel_address'];
        $one  = count($types) === 1 ? $types[0] : '';
        if ($topic !== '' && Links::enabledFor($this->uid)) {
            return self::path($nick, $topic) . ($one ? "?type=$one" : '');
        }
        // The webpages list is the owner's.
        $base = ['article' => 'articles', 'card' => 'cards', 'event' => 'cal', 'post' => 'channel']
            + (local_channel() === $this->uid ? ['webpage' => 'webpages'] : []);
        return $topic === '' && isset($base[$one]) ? "/{$base[$one]}/$nick" : null;
    }
}
