<?php
/** Schaubild der Linie: was gezeigt und bedient wird. Zeichnen, Pruefen und Senden macht schaubild.php. */
if (!function_exists('ko_config')) {
    require_once basename(dirname(__DIR__)) === 'plugins' ? dirname(__DIR__, 4) . '/bin/plugins/' . basename(__DIR__) . '/ko_lib.php' : dirname(__DIR__, 2) . '/bin/ko_lib.php';
}
if (PHP_SAPI !== 'cli' && realpath((string) $_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) { http_response_code(403); exit; }

if (!function_exists('ko_schaubild')) {

function ko_schaubild()
{
    $c = ko_config();
    $z = ko_json_lesen(ko_paths()['zustand']);
    $ts = isset($z['versuch_ts']) && (int) $z['versuch_ts'] > 0 ? (int) $z['versuch_ts'] : null;
    $takt = max(60, (int) $c['sender_takt']);
    $wert = function ($k) use ($z, $ts) { return $ts !== null && isset($z[$k]) && is_scalar($z[$k]) ? $z[$k] : null; };
    $da = $wert('erreichbar');
    $lauf = (string) $wert('wiedergabe');
    $titel = trim((string) $wert('titel'));
    $pos = $wert('position');
    $dauer = $wert('dauer');
    $gilt = $da !== null && (int) $da === 1 && is_int($pos) && is_int($dauer) && $dauer > 0;
    $texte = array('play' => 'BILD.LAEUFT', 'pause' => 'BILD.PAUSE', 'stop' => 'BILD.NICHTS');
    $lagen = array('play' => 'an', 'pause' => 'warn', 'stop' => 'aus');
    $karte = array('name' => $titel !== '' && $titel !== '-' && isset($lagen[$lauf]) && $lauf !== 'stop' ? $titel : ko_t('BILD.K_WIEDERGABE'),
        'lage' => $da !== null && (int) $da !== 1 ? 'fehler' : (isset($lagen[$lauf]) ? $lagen[$lauf] : 'weg'),
        'text' => ko_t($da !== null && (int) $da !== 1 ? 'BILD.STUMM' : (isset($texte[$lauf]) ? $texte[$lauf] : 'BILD.UNBEKANNT')),
        'regler' => array('umschalten', 'stopp', 'zurueckspulen', 'vorspulen', 'zurueck', 'weiter'));
    if ($gilt && $lauf !== 'stop') {
        $karte['anteil'] = 100 * min($pos, $dauer) / $dauer;
        $karte['anteil_text'] = sprintf(ko_t('BILD.VON'), ko_schaubild_uhr($pos), ko_schaubild_uhr($dauer));
        if ($lauf === 'play') { $karte['werte'] = array(array(ko_t('BILD.ENDE'), date('H:i', $ts + max(0, $dauer - $pos)))); }
    }
    $dienst = $wert('dienst');
    $auto = $wert('autostart');
    $karten = array($karte,
        array('name' => ko_t('BILD.K_TON'), 'regler' => array('leiser', 'lauter', 'stumm')),
        array('name' => 'Kodi', 'lage' => $dienst === null ? 'weg' : ((int) $dienst === 1 ? 'an' : 'aus'),
            'text' => $dienst === null ? ko_t('BILD.UNBEKANNT') : ko_t((int) $dienst === 1 ? 'ALLG.LAEUFT' : 'ALLG.GESTOPPT'),
            'werte' => array(array(ko_t('BILD.AUTOSTART'), $auto === null ? '–' : ko_t((int) $auto === 1 ? 'ALLG.EIN' : 'ALLG.AUS'))), 'regler' => array('beenden')));
    $jetzt = time();
    $strecken = array();
    foreach (isset($z['verlauf']) && is_array($z['verlauf']) ? $z['verlauf'] : array() as $x) {
        if (!is_array($x) || count($x) !== 3 || !isset($texte[$x[2]]) || $x[1] < $jetzt - 86400) { continue; }
        $strecken[] = array('von' => (int) $x[0], 'bis' => (int) $x[1], 'art' => $x[2] === 'play' ? 'gut' : ($x[2] === 'pause' ? 'warn' : 'grau'), 'text' => ko_t($texte[$x[2]]));
    }
    $teile = array(
        array('art' => 'karten', 'id' => 'wiedergabe', 'titel' => ko_t('BILD.T_WIEDERGABE'), 'text' => ko_t('BILD.X_WIEDERGABE'), 'karten' => $karten, 'leer' => ko_t('BILD.LEER')),
        array('art' => 'zeitleiste', 'id' => 'verlauf', 'titel' => ko_t('BILD.T_VERLAUF'), 'text' => ko_t('BILD.X_VERLAUF'), 'von' => $jetzt - 86400, 'bis' => $jetzt,
            'spuren' => $strecken ? array(array('name' => ko_t('BILD.K_WIEDERGABE'), 'strecken' => $strecken)) : array(),
            'legende' => array('gut' => ko_t('BILD.LAEUFT'), 'warn' => ko_t('BILD.PAUSE'), 'grau' => ko_t('BILD.NICHTS')), 'leer' => ko_t('BILD.LEER')));
    $hinweis = (string) $c['sender_ein'] !== '1' ? ko_t('BILD.SENDER_AUS') : ((string) $c['rpc_ein'] !== '1' ? ko_t('BILD.RPC_AUS') : '');
    $regler = array();
    foreach (array('umschalten' => array('wiedergabe/umschalten', 'BILD.R_UMSCHALTEN'), 'stopp' => array('wiedergabe/stopp', 'BILD.R_STOPP'),
                 'zurueckspulen' => array('wiedergabe/zurueckspulen', 'BILD.R_ZURUECKSPULEN'), 'vorspulen' => array('wiedergabe/vorspulen', 'BILD.R_VORSPULEN'),
                 'zurueck' => array('wiedergabe/zurueck', 'BILD.R_ZURUECK'), 'weiter' => array('wiedergabe/weiter', 'BILD.R_WEITER'),
                 'leiser' => array('ton/leiser', 'BILD.R_LEISER'), 'lauter' => array('ton/lauter', 'BILD.R_LAUTER'), 'stumm' => array('ton/stumm_umschalten', 'BILD.R_STUMM'),
                 'beenden' => array('beenden', 'BILD.R_BEENDEN')) as $id => $x) {
        $regler[] = array('id' => $id, 'befehl' => $x[0], 'name' => ko_t($x[1]), 'rueckmeldung' => false) + ($id === 'beenden' ? array('frage' => ko_t('BILD.F_BEENDEN')) : array());
    }
    return array('stand' => $ts, 'alt_ab' => 3 * $takt + 60, 'hinweis' => $hinweis, 'teile' => $teile, 'regler' => $regler);
}

function ko_schaubild_uhr($s) { return sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60); }

function ko_schaubild_grund($g)
{
    $t = array('AKTUALISIERUNG' => 'BILD.G_AKTUALISIERUNG', 'ADRESSE' => 'BILD.G_ADRESSE', 'KODI_ANTWORTET_NICHT' => 'BILD.G_STUMM', 'KODI_ANMELDUNG' => 'BILD.G_ANMELDUNG', 'KEIN_SPIELER' => 'BILD.G_KEIN_SPIELER');
    return isset($t[$g]) ? ko_t($t[$g]) : sprintf(ko_t('BILD.G_SONST'), $g);
}

function ko_schaubild_speichern($block)
{
    $c = ko_config(true);
    $c['schaubild_takt'] = (string) $block['takt'];
    $c['schaubild_steuern'] = (string) $block['steuern'];
    return ko_config_schreiben($c) ? true : sprintf(ko_t('BILD.G_SONST'), KO_CFGDATEI);
}

function ko_schaubild_linie()
{
    static $L = null;
    if ($L !== null) { return $L; }
    $L = array(
        't' => 'ko_t',
        'titel' => 'Kodi NG',
        'bild' => 'ko_schaubild',
        'cfg' => function () { $c = ko_config(true); return array('schaubild' => array('takt' => $c['schaubild_takt'], 'steuern' => $c['schaubild_steuern'])); },
        'speichern' => 'ko_schaubild_speichern',
        'befehle' => function () {
            list($z) = ko_bb_zuordnung();
            if ($z === null) { return array(); }
            foreach (ko_mqtt_befehle() as $schl => $x) {
                $z['befehle'][$x[0]]['tun'] = function ($w, $t) use ($schl) {
                    $q = ko_bb_tun($schl, 'die Oberflaeche');
                    return array($q[0], $q[1] === '' ? '' : ko_schaubild_grund($q[1]));
                };
            }
            return $z;
        },
        'sperre' => function ($befehl, $wert) { return ko_upgrade_laeuft() ? ko_schaubild_grund('AKTUALISIERUNG') : ''; },
    );
    return $L;
}

}
return ko_schaubild_linie();
