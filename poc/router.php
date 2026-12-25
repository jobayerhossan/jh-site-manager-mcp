<?php
declare(strict_types=1);

// Deliberately loopback-only transport experiment; not a production OAuth server.
const PROTOCOL = '2025-11-25';
const VERSIONS = ['2025-11-25', '2025-06-18', '2025-03-26'];
const TOOL = 'get_server_info';

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function reply(int $status, ?array $payload = null): never {
    http_response_code($status);
    if ($payload !== null) {
        header('Content-Type: application/json');
        echo json_encode($payload, JSON_THROW_ON_ERROR);
    }
    exit;
}

function result(int|string $id, array|object $value): never {
    reply(200, ['jsonrpc' => '2.0', 'id' => $id, 'result' => $value]);
}

function rpcError(int $status, int|string|null $id, int $code, string $message): never {
    reply($status, ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]]);
}

$host = $_SERVER['HTTP_HOST'] ?? '';
if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    || !preg_match('/^127\\.0\\.0\\.1(?::[0-9]{1,5})?$/D', $host)) {
    reply(403);
}
if (isset($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN'] !== 'http://' . $host) {
    reply(403);
}
if (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) !== '/mcp') {
    reply(404);
}
$token = getenv('MCP_POC_TOKEN');
if (!is_string($token) || strlen($token) < 32) {
    reply(503);
}
if (!hash_equals('Bearer ' . $token, $_SERVER['HTTP_AUTHORIZATION'] ?? '')) {
    header('WWW-Authenticate: Bearer');
    reply(401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    reply(405);
}
if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
    reply(415);
}
$accept = array_map(static fn($part) => trim(explode(';', $part)[0]), explode(',', strtolower($_SERVER['HTTP_ACCEPT'] ?? '')));
if (!in_array('application/json', $accept, true) || !in_array('text/event-stream', $accept, true)) {
    reply(406);
}
$headerVersion = $_SERVER['HTTP_MCP_PROTOCOL_VERSION'] ?? null;
if ($headerVersion !== null && !in_array($headerVersion, VERSIONS, true)) {
    reply(400);
}
$raw = file_get_contents('php://input', false, null, 0, 65537);
if ($raw === false || strlen($raw) > 65536) {
    reply(413);
}
try {
    $request = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    rpcError(400, null, -32700, 'Parse error');
}
if (!is_object($request) || ($request->jsonrpc ?? null) !== '2.0' || !is_string($request->method ?? null)) {
    rpcError(400, null, -32600, 'Invalid request');
}
$hasId = property_exists($request, 'id');
$id = $request->id ?? null;
if ($hasId && !is_int($id) && !is_string($id)) {
    rpcError(400, null, -32600, 'Invalid request ID');
}
$params = $request->params ?? (object)[];
if (!is_object($params)) {
    rpcError(400, $id, -32602, 'Params must be an object');
}
if (!$hasId) {
    // No response body for accepted notifications; no mutation available.
    reply($request->method === 'notifications/initialized' ? 202 : 400);
}
switch ($request->method) {
    case 'initialize':
        if (!is_string($params->protocolVersion ?? null) || !is_object($params->capabilities ?? null)
            || !is_object($params->clientInfo ?? null) || !is_string($params->clientInfo->name ?? null)
            || !is_string($params->clientInfo->version ?? null)) {
            rpcError(200, $id, -32602, 'Invalid initialization parameters');
        }
        result($id, [
            'protocolVersion' => in_array($params->protocolVersion, VERSIONS, true) ? $params->protocolVersion : PROTOCOL,
            'capabilities' => ['tools' => (object)[]],
            'serverInfo' => ['name' => 'jh-site-manager-poc', 'version' => '0.0.1'],
        ]);
    case 'ping':
        result($id, (object)[]);
    case 'tools/list':
        result($id, ['tools' => [[
            'name' => TOOL,
            'description' => 'Returns non-sensitive information about this local proof of concept.',
            'inputSchema' => ['type' => 'object', 'properties' => (object)[], 'additionalProperties' => false],
            'annotations' => ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false],
        ]]]);
    case 'tools/call':
        if (($params->name ?? null) !== TOOL || (isset($params->arguments) && (!is_object($params->arguments) || count(get_object_vars($params->arguments)) !== 0))) {
            rpcError(200, $id, -32602, 'Unknown tool or invalid arguments');
        }
        $info = ['name' => 'JH Site Manager', 'version' => '0.0.1', 'mode' => 'local transport proof of concept', 'transport' => 'streamable-http-json', 'readOnly' => true];
        result($id, ['content' => [['type' => 'text', 'text' => json_encode($info, JSON_THROW_ON_ERROR)]], 'isError' => false]);
    default:
        rpcError(200, $id, -32601, 'Method not found');
}
