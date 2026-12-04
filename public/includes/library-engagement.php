<?php
declare(strict_types=1);

function kb_library_engagement_path(): string
{
    return kb_storage_path('library/engagement.json');
}

function kb_library_engagement_read(): array
{
    $path = kb_library_engagement_path();
    if (!is_file($path)) return ['resources' => [], 'reports' => []];
    $data = json_decode((string) file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($data) || !is_array($data['resources'] ?? null) || !is_array($data['reports'] ?? null)) throw new RuntimeException('Library engagement data is invalid.');
    return $data;
}

function kb_library_engagement_update(callable $change): mixed
{
    kb_ensure_directory(kb_storage_path('cache'));
    kb_ensure_directory(dirname(kb_library_engagement_path()));
    $lock = fopen(kb_storage_path('cache/library-engagement.lock'), 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Unable to lock library engagement data.');
    try {
        $data = kb_library_engagement_read();
        $result = $change($data);
        $text = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
        $temporary = tempnam(dirname(kb_library_engagement_path()), '.engagement-');
        if (!$temporary || file_put_contents($temporary, $text, LOCK_EX) === false || !rename($temporary, kb_library_engagement_path())) {
            if ($temporary && is_file($temporary)) unlink($temporary);
            throw new RuntimeException('Unable to save library engagement data.');
        }
        chmod(kb_library_engagement_path(), 0640);
        return $result;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function kb_library_engagement_visitor_key(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) kb_start_session();
    if (!isset($_SESSION['_kb_library_visitor']) || !is_string($_SESSION['_kb_library_visitor'])) $_SESSION['_kb_library_visitor'] = bin2hex(random_bytes(32));
    return hash('sha256', $_SESSION['_kb_library_visitor']);
}

function kb_library_engagement_summary(string $slug): array
{
    $data = kb_library_engagement_read();
    $item = $data['resources'][$slug] ?? [];
    return [
        'views' => max(0, (int) ($item['views'] ?? 0)),
        'helpful' => is_array($item['votes'] ?? null) ? count(array_filter($item['votes'], static fn (string $vote): bool => $vote === 'helpful')) : 0,
        'not_helpful' => is_array($item['votes'] ?? null) ? count(array_filter($item['votes'], static fn (string $vote): bool => $vote === 'not_helpful')) : 0,
    ];
}

function kb_library_engagement_current_vote(string $slug, string $visitor): ?string
{
    $data = kb_library_engagement_read();
    $vote = $data['resources'][$slug]['votes'][$visitor] ?? null;
    return in_array($vote, ['helpful', 'not_helpful'], true) ? $vote : null;
}

function kb_library_engagement_record(string $slug, string $visitor, string $action, array $input = []): array
{
    return kb_library_engagement_update(static function (array &$data) use ($slug, $visitor, $action, $input): array {
        if ($action === 'resolve') {
            $id = (string) ($input['report_id'] ?? '');
            $status = (string) ($input['status'] ?? '');
            if (!in_array($status, ['resolved', 'dismissed'], true)) throw new InvalidArgumentException('Choose a valid report status.');
            foreach ($data['reports'] as &$report) {
                if (($report['id'] ?? '') === $id) { $report['status'] = $status; $report['updated_at'] = gmdate('Y-m-d\TH:i:s\Z'); return ['success' => true]; }
            }
            unset($report);
            throw new InvalidArgumentException('Report not found.');
        }

        if (!isset($data['resources'][$slug]) || !is_array($data['resources'][$slug])) {
            $data['resources'][$slug] = ['views' => 0, 'viewers' => [], 'votes' => []];
        }
        $item = &$data['resources'][$slug];
        if (!isset($item['viewers']) || !is_array($item['viewers'])) $item['viewers'] = [];
        if (!isset($item['votes']) || !is_array($item['votes'])) $item['votes'] = [];
        if (!isset($item['reporters']) || !is_array($item['reporters'])) $item['reporters'] = [];

        if ($action === 'view') {
            $today = gmdate('Y-m-d');
            $cutoff = gmdate('Y-m-d', strtotime('-30 days'));
            foreach ($item['viewers'] as $day => $_) if ($day < $cutoff) unset($item['viewers'][$day]);
            $item['viewers'][$today] ??= [];
            if (!isset($item['viewers'][$today][$visitor])) { $item['viewers'][$today][$visitor] = true; $item['views'] = max(0, (int) ($item['views'] ?? 0)) + 1; }
        } elseif ($action === 'vote') {
            $vote = (string) ($input['vote'] ?? '');
            if (!in_array($vote, ['helpful', 'not_helpful'], true)) throw new InvalidArgumentException('Choose helpful or not helpful.');
            $item['votes'][$visitor] = $vote;
        } elseif ($action === 'report') {
            $reason = (string) ($input['reason'] ?? '');
            $message = trim((string) ($input['message'] ?? ''));
            if (!in_array($reason, ['incorrect', 'copyright', 'inappropriate', 'broken', 'other'], true)) throw new InvalidArgumentException('Choose a report reason.');
            if (mb_strlen($message) > 1000) throw new InvalidArgumentException('Report details must be under 1000 characters.');
            $lastReport = strtotime((string) ($item['reporters'][$visitor] ?? ''));
            if ($lastReport !== false && $lastReport > time() - 300) throw new InvalidArgumentException('Please wait a few minutes before reporting this document again.');
            $item['reporters'][$visitor] = gmdate('Y-m-d\TH:i:s\Z');
            if (count($data['reports']) >= 1000) array_shift($data['reports']);
            $data['reports'][] = ['id' => bin2hex(random_bytes(12)), 'resource_slug' => $slug, 'reason' => $reason, 'message' => $message, 'status' => 'pending', 'created_at' => gmdate('Y-m-d\TH:i:s\Z')];
        } else {
            throw new InvalidArgumentException('Unknown library interaction.');
        }

        return kb_library_engagement_summary_from_item($item);
    });
}

function kb_library_engagement_summary_from_item(array $item): array
{
    $votes = is_array($item['votes'] ?? null) ? $item['votes'] : [];
    return [
        'views' => max(0, (int) ($item['views'] ?? 0)),
        'helpful' => count(array_filter($votes, static fn (string $vote): bool => $vote === 'helpful')),
        'not_helpful' => count(array_filter($votes, static fn (string $vote): bool => $vote === 'not_helpful')),
    ];
}
