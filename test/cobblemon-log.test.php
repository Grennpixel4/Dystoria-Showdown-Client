<?php

require __DIR__ . '/../replay.pokemonshowdown.com/cobblemon-log.lib.php';

function check($ok, $what) {
	if (!$ok) {
		fwrite(STDERR, "FAIL: $what\n");
		exit(1);
	}
}

$battle = json_decode(file_get_contents(__DIR__ . '/cobblemon-battle.json'), true);
$expected = str_replace("\r", '', file_get_contents(__DIR__ . '/cobblemon-battle.log'));

$replay = cobblemonReplay($battle);
check($replay['log'] === $expected, 'log matches the spectator view');
check($replay['format'] === 'Cobblemon Singles', 'format');
check($replay['players'] === ['ReplayTestA', 'ReplayTestB'], 'players');

$renamed = $battle;
$renamed['showdownMessages'][] = "update\n|-extremelyeffective|p2a: x\n|-mostlyineffective|p2a: x\n|-nothing";
check(str_ends_with(cobblemonReplay($renamed)['log'], "|-supereffective|p2a: x\n|-resisted|p2a: x\n|-activate||move: Splash"), 'Cobblemon-only actions use names the viewer knows');

$cutName = $battle;
$cutName['showdownMessages'] = str_replace('|Pikachu,', '|Charring Fangs,', $battle['showdownMessages']);
$cutName['pokemonUUIDMap'] = str_replace('Sparky', 'Charring Fan', $battle['pokemonUUIDMap']);
check(str_contains(cobblemonReplay($cutName)['log'], '|move|p1a: Charring Fangs|'), 'cut species names are restored');

$badNames = $battle;
$badNames['pokemonUUIDMap'] = array_map(fn() => "A|B\n|raw|<b>", $battle['pokemonUUIDMap']);
check(!str_contains(cobblemonReplay($badNames)['log'], '|raw|'), 'nicknames are stripped of log separators');

$unfinished = $battle;
$unfinished['showdownMessages'] = array_slice($battle['showdownMessages'], 0, 5);
check(cobblemonReplay($unfinished) === null, 'unfinished battle is refused');
check(cobblemonReplay([]) === null, 'empty upload is refused');

echo "ok\n";
