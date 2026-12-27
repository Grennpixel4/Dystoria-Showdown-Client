<?php

function cobblemonReplay(array $battle): ?array {
	$messages = $battle['showdownMessages'] ?? null;
	$playerNames = $battle['uuidMap'] ?? null;
	$pokemonNames = $battle['pokemonUUIDMap'] ?? null;
	if (!is_array($messages) || !is_array($playerNames) || !is_array($pokemonNames)) return null;

	$clean = fn($name) => trim(preg_replace('/[|,\x00-\x1F\x7F]+/', ' ', (string)$name));
	$playerNames = array_map($clean, $playerNames);
	$pokemonNames = array_map($clean, $pokemonNames);

	$lines = [];
	foreach ($messages as $message) {
		// sideupdate and end messages hold private teams and stats
		if (!is_string($message) || !str_starts_with($message, "update\n")) continue;
		$update = explode("\n", substr($message, 7));
		for ($i = 0; $i < count($update); $i++) {
			if (str_starts_with($update[$i], '|split|')) {
				$i++; // skip the exact HP line, keep the public one
				continue;
			}
			if (str_starts_with($update[$i], '|pp_update|')) continue;
			$lines[] = $update[$i];
		}
	}
	$log = implode("\n", $lines);

	$format = 'Cobblemon ' . (preg_match('/^\|gametype\|([a-z]+)$/m', $log, $match) ? ucfirst($match[1]) : 'Battle');
	$log = preg_replace('/^\|tier\|$/m', "|tier|$format", $log);

	// actions the viewer does not know
	$log = preg_replace('/^\|-extremelyeffective\|/m', '|-supereffective|', $log);
	$log = preg_replace('/^\|-mostlyineffective\|/m', '|-resisted|', $log);
	$log = preg_replace('/^\|-nothing$/m', '|-activate||move: Splash', $log);

	$uuid = '[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}';

	// Cobblemon's nickname box cuts long species names to 12 characters
	preg_match_all("/^\|(?:switch|drag)\|p\d[a-z]: ($uuid)\|([^,|\n]+)/m", $log, $entries, PREG_SET_ORDER);
	foreach ($entries as [, $id, $species]) {
		if (($pokemonNames[$id] ?? '') === trim(substr($species, 0, 12))) $pokemonNames[$id] = $species;
	}

	// Cobblemon adds the UUID to the details as well as using it as the name
	$log = preg_replace_callback("/, ($uuid)(?=[,|\n]|$)/", fn($m) => isset($pokemonNames[$m[1]]) ? '' : $m[0], $log);
	$log = preg_replace_callback("/$uuid/", fn($m) => $playerNames[$m[0]] ?? $pokemonNames[$m[0]] ?? $m[0], $log);

	preg_match_all('/^\|player\|p\d\|([^|\n]+)/m', $log, $players);
	if (count($players[1]) < 2 || !preg_match('/^\|(win\||tie$)/m', $log)) return null;

	return ['format' => $format, 'players' => $players[1], 'log' => $log];
}
