<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';
require_once dirname(__DIR__) . '/includes/learning-library.php';
require_once dirname(__DIR__) . '/includes/library-engagement.php';
kb_start_session();
header('Cache-Control: private, no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) { header('Allow: GET, POST'); kb_json_response(['success' => false, 'message' => 'Method not allowed.'], 405); }
$input = $method === 'POST' ? kb_request_input() : $_GET;
if ($method === 'POST') kb_require_csrf(is_string($input['_csrf'] ?? null) ? $input['_csrf'] : null, true);

try {
    if ($method === 'GET' && ($input['admin'] ?? '') === '1') {
        kb_require_admin_user(true);
        $data = kb_library_engagement_read();
        $resources = [];
        foreach (kb_library_resources(true) as $resource) $resources[$resource['slug']] = $resource['title'];
        $reports = array_reverse(array_map(static function (array $report) use ($resources): array {
            $report['resource_title'] = $resources[$report['resource_slug']] ?? 'Removed resource';
            return $report;
        }, $data['reports']));
        kb_json_response(['success' => true, 'reports' => $reports]);
    }

    $action = (string) ($input['action'] ?? '');
    if ($method === 'POST' && $action === 'resolve') {
        kb_require_admin_user(true);
        kb_library_engagement_record('', '', 'resolve', $input);
        kb_json_response(['success' => true, 'message' => 'Report status updated.']);
    }

    $slug = is_string($input['slug'] ?? null) ? $input['slug'] : '';
    $resource = kb_library_resource($slug);
    if (!$resource) kb_json_response(['success' => false, 'message' => 'Resource not found.'], 404);
    $visitor = kb_library_engagement_visitor_key();
    if ($method === 'GET') {
        kb_json_response(['success' => true, 'stats' => kb_library_engagement_summary($slug), 'vote' => kb_library_engagement_current_vote($slug, $visitor)]);
    }
    if (!in_array($action, ['view', 'vote', 'report'], true)) throw new InvalidArgumentException('Unknown library interaction.');
    $stats = kb_library_engagement_record($slug, $visitor, $action, $input);
    kb_json_response(['success' => true, 'stats' => $stats, 'message' => $action === 'report' ? 'Thank you. Your report was sent to the Academy team.' : 'Your feedback has been saved.']);
} catch (InvalidArgumentException $error) {
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 422);
} catch (Throwable $error) {
    error_log('Library feedback failed: ' . $error->getMessage());
    kb_json_response(['success' => false, 'message' => 'Unable to save this action. Please try again later.'], 500);
}
