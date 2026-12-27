<?php

// CobblemonTools sends no API key with replays, so uploads are limited by IP

require_once 'replays.lib.php';
require_once 'cobblemon-log.lib.php';

header('Content-Type: application/json');

function fail($status, $error) {
	http_response_code($status);
	die(json_encode(['error' => $error]));
}

$ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
if (!in_array($ip, $cobblemon_upload_ips ?? [], true)) {
	error_log("cobblemon-upload: refused $ip");
	fail(403, 'not allowed');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'POST only');

$battle = json_decode(file_get_contents('php://input'), true);
$replay = is_array($battle) ? cobblemonReplay($battle) : null;
if (!$replay) fail(400, 'not a finished battle');

$id = 'cobblemon-' . bin2hex(random_bytes(8));
$players = implode(',', $replay['players']);
$formatid = $Replays->toID($replay['format']);
$time = time();

// private = 1 with no password means unlisted
$db = $Replays->db;
$db->beginTransaction();
$db->prepare("INSERT INTO replays (id, format, players, log, uploadtime, formatid, private) VALUES (?, ?, ?, ?, ?, ?, 1)")
	->execute([$id, $replay['format'], $players, $replay['log'], $time, $formatid]);
$addPlayer = $db->prepare("INSERT INTO replayplayers (playerid, formatid, id, uploadtime, private, format, players) VALUES (?, ?, ?, ?, 1, ?, ?) ON CONFLICT DO NOTHING");
foreach ($replay['players'] as $player) {
	$addPlayer->execute([$Replays->toID($player), $formatid, $id, $time, $replay['format'], $players]);
}
$db->commit();

$url = "https://replay.dystorialab.org/$id";
echo json_encode(['battle_url' => $url, 'battle_url_with_teams' => $url]);
