<?php
/**
 * Kodi NG fuer LoxBerry - Admin-Oberflaeche
 * Reiter: Einstellungen | Schaubild | MQTT | Einbindung in Loxone | Test | Logdateien
 * Kompatibel mit PHP 7.4 und PHP 8.x (LoxBerry 3.x/4.x).
 *
 * Grundlage: LoxBerry-Plugin-Kodi 0.1.2 von Christian Fenzl (christianTF).
 *
 * WICHTIG: LBWeb::lbheader() setzt SDK-GLOBALS und wuerde gleichnamige
 * Plugin-Variablen ueberschreiben - daher tragen hier ALLE Variablen ein
 * ko_-Praefix.
 *
 * Diese Datei ist NUR Bedienoberflaeche. Pfade, Konfiguration, MQTT, Kodi und
 * die Vorlagen stehen in bin/ko_lib.php, die Selbstpruefung und die Aktionen
 * des Reiters Test in ko_test.php daneben.
 */

require_once __DIR__ . '/eingaben.php';
eingaben_pruefen(array('tts_ziel_art' => 1, 'tts_ziel_ein' => 1, 'tts_ziel_laut' => 1, 'tts_ziel_loeschen' => 1,
    'tts_ziel_sprache' => 1, 'tts_ziel_wo' => 1));
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
/* Fehler NICHT auf die Seite. Bis 1.1.9 stand hier '1'; im Fehlerfall standen
 * damit Pfade und Quelltextausschnitte in der Oberflaeche. Was schiefgeht,
 * gehoert ins Protokoll des Webservers und in den Reiter Logdateien. */
ini_set('display_errors', '0');

/* Die Bibliothek liegt unter bin/, nicht neben dieser Datei.
 *
 * Auf dem installierten LoxBerry liegen bin/ und webfrontend/htmlauth/ in
 * getrennten Baeumen - eine feste Zahl ".." trifft den anderen nicht. Gesucht
 * wird deshalb ueber eine Kandidatenliste, und findet keiner etwas, wird
 * GESAGT welche Datei wo gesucht wurde. Ein stiller Ausfall saehe aus wie
 * eine leere Seite. */
/* Welche Lage gilt, entscheidet der eigene Ablageort, nicht die Reihenfolge
 * der Versuche (Bauart ZendureSolarFlow 0.9.26): liegt diese Datei unter
 * .../plugins/<ordner>, ist sie installiert - webfrontend/htmlauth/plugins/
 * <ordner>/ liegt vier Ebenen unter der Wurzel, bin/plugins/<ordner>/ drei.
 * Sonst liegt sie in einem ausgepackten Archiv, und bin/ steht neben
 * webfrontend/. Bis 1.2.9 wurde der Installationsort auch aus einem Archiv
 * heraus VOR dessen eigener Bibliothek probiert; aus einem Archiv nahe der
 * Laufwerkswurzel war das /bin/plugins/htmlauth/ko_lib.php, und was dort
 * lag, lief als Bibliothek (in WSL gemessen, Pruefung-KODI-NG-1.2.10,
 * Fall P1). LBPBINDIR, LBHOMEDIR und LBPPLUGINDIR sagen, wo die Anlage
 * liegt, nicht wo diese Datei liegt - sie entscheiden das nicht mehr. */
if (basename(dirname(__DIR__)) === 'plugins') {
    $ko_kandidaten = array(dirname(dirname(dirname(dirname(__DIR__))))
                   . '/bin/plugins/' . basename(__DIR__) . '/ko_lib.php');
} else {
    $ko_kandidaten = array(dirname(dirname(__DIR__)) . '/bin/ko_lib.php');
}

$ko_lib = '';
foreach ($ko_kandidaten as $ko_k) {
    if (is_file($ko_k)) { $ko_lib = $ko_k; break; }
}
if ($ko_lib === '') {
    header('Content-Type: text/html; charset=utf-8');
    echo '<h2>Kodi NG</h2><p><b>ko_lib.php wurde nicht gefunden.</b> '
       . 'Gesucht wurde an diesen Stellen:</p><ul>';
    foreach ($ko_kandidaten as $ko_k) {
        echo '<li><code>' . htmlspecialchars($ko_k, ENT_QUOTES, 'UTF-8') . '</code></li>';
    }
    echo '</ul><p>Meist hilft ein erneutes Installieren des Plugins.</p>';
    exit;
}
require_once $ko_lib;
require_once __DIR__ . '/ko_test.php';

if (class_exists('LBSystem', false) === false) {
    $ko_sdk = ko_paths()['home'] . '/libs/phplib/loxberry_system.php';
    if (ko_paths()['home'] !== '' && file_exists($ko_sdk)) {
        require_once $ko_sdk;
        require_once ko_paths()['home'] . '/libs/phplib/loxberry_web.php';
    }
}

/* ================= Reiter: EINE Quelle =================
   Diese Liste steht genau einmal und AUSGESCHRIEBEN. Rechnete man sie aus
   einem Feld, saehe hausstandard_pruefen.py sie nicht mehr - und ein "-" in
   der Spalte tab sammelt sich beim Ueberfliegen wie ein Haken ein. Dass sie
   dadurch von der Leiste und den Bereichen abweichen KANN, ist der Preis;
   dagegen steht keine Hoffnung, sondern die Zeile im Reiter Test, die alle
   drei Stellen gegeneinander haelt. */
$ko_reiter = array('tab-settings', 'tab-schaubild', 'tab-mqtt', 'tab-loxone', 'tab-test', 'tab-log');

$ko_tab = 'tab-settings';
// is_string zuerst: mit activetab[]=x waere (string) eine Umwandlung eines
// Feldes und meldete das auch. Alle uebrigen Zweige dieser Datei pruefen so.
if (isset($_POST['activetab']) && is_string($_POST['activetab'])
    && in_array($_POST['activetab'], $ko_reiter, true)) {
    $ko_tab = (string) $_POST['activetab'];
} elseif (isset($_GET['form']) && is_string($_GET['form'])
          && in_array('tab-' . $_GET['form'], $ko_reiter, true)) {
    // is_string auch hier - bis 1.2.6 fehlte es genau in diesem Zweig, und
    // index.php?form[]=x schrieb unter PHP 8.4 bei jedem Aufruf eine Warnung.
    $ko_tab = 'tab-' . $_GET['form'];
}

/** Klasse fuer den gerade sichtbaren Reiter bzw. Bereich. */
function ko_aktiv($id) { global $ko_tab; return $ko_tab === $id ? ' sm-active' : ''; }

/** Kam die Anfrage als POST?
 *
 * Mit isset, nicht blank: $_SERVER['REQUEST_METHOD'] gibt es unter der
 * Kommandozeile NICHT, und diese Datei wird dort aufgerufen - von
 * installationslage_pruefen.py und von jedem Prueflauf. Der gemeinsame
 * Vorlauf des Pruefstands setzt die Variable selbst nach und hat den Zugriff
 * damit VERDECKT; unter PHP 8.4 ist er eine Warnung. Ein Pruefstand, der die
 * Lage bequemer aufbaut als sie ist, bestaetigt den Fehler, statt ihn zu
 * finden. */
function ko_ist_post()
{
    return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** X-2: ein eingetippter Wert fuer die Einmalmeldung - hoechstens 200
 *  Zeichen, und nur gueltiges UTF-8 (sonst scheiterte json_encode, und die
 *  Seite kaeme ohne Umleitung). */
function ko_eingabe_text($s)
{
    $s = (string) $s;
    if (!preg_match('//u', $s)) { return ''; }
    return preg_match('/^.{0,200}/su', $s, $m) ? $m[0] : '';
}

/** X-2: der Wert eines Formularfelds - nach einer Beanstandung der
 *  eingetippte, sonst der gespeicherte. */
function ko_feld($formular, $k, $gespeichert)
{
    global $ko_eingaben;
    if (is_array($ko_eingaben) && $ko_eingaben['formular'] === $formular
        && array_key_exists($k, $ko_eingaben['felder'])) {
        return (string) $ko_eingaben['felder'][$k];
    }
    return (string) $gespeichert;
}

/** X-2: das beanstandete Feld markieren (rot umrandet, aria-invalid). */
function ko_falsch($formular, $k)
{
    global $ko_eingaben;
    if (is_array($ko_eingaben) && $ko_eingaben['formular'] === $formular
        && in_array($k, $ko_eingaben['falsch'], true)) {
        return ' class="sm-beanstandet" aria-invalid="true"';
    }
    return '';
}

/**
 * Ein Argument fuer die Schale anfuehren, Byte fuer Byte: fuer Themen, Werte und Texte, nicht fuer Pfade.
 * Bis 1.2.23 stand hier escapeshellarg(). Es verwirft unter PHP 7.4 jedes Byte, das im LC_CTYPE kein gueltiges Zeichen ist; Apache startet mit LANG=C, eine
 * Befehlsbruecke ohne LANG: aus "Kueche" mit Umlaut wurde "Kche", ohne Fehler (am Geraet gemessen 01.11.2026). setlocale() fehlt, wo keine UTF-8-Locale
 * erzeugt ist, und aendert basename() und PCRE. Einfache Anfuehrungszeichen sind fuer sh und dash byte-erhaltend; ein Nullbyte kann kein Argument tragen.
 */
function ko_shell_arg($s)
{
    return "'" . str_replace("'", "'\\''", str_replace("\0", '', (string) $s)) . "'";
}

/** Einen Schluessel ueber den Helfer setzen - und die ANTWORT lesen.
 *
 *  Bis 1.2.6 wurde sie an allen vier action=change-Stellen verworfen. Der
 *  Helfer antwortet seit 1.2.0 ausdruecklich mit "Error", wenn das Schreiben
 *  scheitert - genau damit die Oberflaeche nicht mehr "eingeschaltet" meldet,
 *  was nicht eingeschaltet ist. Die Falle stand eine Ebene hoeher noch da:
 *  bei nicht schreibbarer config.txt zeigte die Seite "Gespeichert", und ins
 *  Protokoll ging "Lizenzschluessel gesetzt".
 *
 *  Rueckgabe: '' bei Erfolg, sonst der Grund. */
function ko_helfer_setzen($schluessel, $wert)
{
    $j = ko_helper_json('action=change key=' . escapeshellarg((string) $schluessel)
        . ' value=' . ko_shell_arg((string) $wert));
    if (!is_array($j)) { return ko_t('MELDUNG.HELFER_STUMM'); }
    if (isset($j['status']) && $j['status'] === 'OK') { return ''; }
    return isset($j['reason']) ? (string) $j['reason']
        : (isset($j['status']) ? (string) $j['status'] : '?');
}

/** Gruppe 10 (1.2.22, Entwurf 3.6, E4): Kodis Fernsteuerung aus dem Heimnetz (esallinterfaces in der
 *  advancedsettings.xml des Plugins) ueber den Helfer setzen und die Antwort lesen. Rueckgabe: '' bei Erfolg,
 *  sonst der Grund. Wirkt erst nach einem Neustart von Kodi. */
function ko_netz_setzen($soll)
{
    $j = ko_helper_json('action=advnetz value=' . ((string) $soll === '1' ? '1' : '0'));
    if (!is_array($j)) { return ko_t('MELDUNG.HELFER_STUMM'); }
    if (isset($j['status']) && $j['status'] === 'OK') { return ''; }
    return isset($j['reason']) ? (string) $j['reason']
        : (isset($j['status']) ? (string) $j['status'] : '?');
}

/**
 * 1.2.29: Rueckruf 'nachziehen' des Sicherungsmoduls - nach dem Speichern von kodi.json, wie bis 1.2.28 im
 * Rueckspielzweig: Abodatei, Autostart, Statussender, Fernsteuerung aus dem Heimnetz, Addon-Felder und Lizenzen.
 * $vorher ist die geltende Konfiguration vor dem Zurueckspielen, $r das Ergebnis des Moduls (die Teile in
 * $r['teile'], gelesen und geprueft vom Modul). Rueckgabe: die Saetze, die sagen, was geschah.
 */
function ko_sicherung_nachziehen($vorher, $r, $lizenz_auch)
{
    $m = array();
    // KODI-c1: das Praefix kann gewechselt haben.
    list($abo_stand, , $abo_datei) = ko_abodatei_nachfuehren();
    if ($abo_stand === 0) {
        $m[] = sprintf(ko_t('MQTT.M_ABODATEI_FEHL'), ko_e($abo_datei));
    }
    $teile = (is_array($r) && isset($r['teile']) && is_array($r['teile'])) ? $r['teile'] : array();

    /* Autostart nachziehen - und die Antwort lesen. */
    if (isset($teile['autostart'])) {
        $grund = ko_helfer_setzen('kodiautostart', (int) $teile['autostart']);
        $m[] = $grund === ''
            ? sprintf(ko_t('SICH.U_AUTOSTART'), $teile['autostart'] === '1' ? ko_t('ALLG.EIN') : ko_t('ALLG.AUS'))
            : sprintf(ko_t('SICH.U_AUTOSTART_FEHL'), ko_e($grund));
    }
    /* Und sagen, was mit dem Statussender geschah - er liest die Konfiguration beim naechsten Cron-Durchgang. */
    $cfg = ko_config();
    $m[] = sprintf(ko_t('SICH.U_SENDER'), (string) $cfg['sender_ein'] === '1' ? ko_t('ALLG.EIN') : ko_t('ALLG.AUS'));
    /* 1.2.22 (Entwurf 3.6): hat die Sicherung die Fernsteuerung aus dem Heimnetz anders gestellt, folgt die
     * advancedsettings.xml ueber den Helfer (wirkt nach Kodi-Neustart). */
    $netz_vorher = (is_array($vorher) && isset($vorher['fernsteuerung_netz_ein'])) ? (string) $vorher['fernsteuerung_netz_ein'] : '';
    if ((string) $cfg['fernsteuerung_netz_ein'] !== $netz_vorher) {
        $grund = ko_netz_setzen($cfg['fernsteuerung_netz_ein']);
        $m[] = $grund === ''
            ? ko_t((string) $cfg['fernsteuerung_netz_ein'] === '1' ? 'LOX.M_NETZ_AUF' : 'LOX.M_NETZ_ZU')
            : sprintf(ko_t('LOX.M_NETZ_FEHL'), ko_e($grund));
    }

    /* Die Addon-Felder. Sie lassen sich nur schreiben, wenn Kodi steht - sonst schreibt Kodi beim Beenden seine
     * eigene Datei zurueck und macht die Aenderung ungeschehen. Statt still zu scheitern, wird gesagt was ist. */
    if (!empty($teile['addon']) && is_array($teile['addon'])) {
        /* Die Felder, die DEM PLUGIN gehoeren (Adresse des LoxBerry, UDP-Eingang, Schalter, Thema), kommen NICHT aus
         * der Sicherung, sondern aus dem Soll DIESES Geraets (Befund U4, 29.09.2026): beim Umzug stand sonst die IP
         * des alten LoxBerry im Addon, und die Meldung sagte "uebernommen". Was hier nicht zu ermitteln ist, wird
         * nicht geschrieben (wie beim Knopf im Reiter MQTT). Danach wird Ist gegen Soll gehalten. */
        $asoll = ko_addon_soll();
        $schreib = array();
        $vom_geraet = array();
        $nicht = array();
        foreach ($teile['addon'] as $k => $v) {
            if (array_key_exists($k, $asoll)) {
                if ((string) $asoll[$k] === '') { $nicht[] = $k; continue; }
                $schreib[$k] = (string) $asoll[$k];
                $vom_geraet[] = $k;
            } else {
                $schreib[$k] = (string) $v;
            }
        }
        $st = ko_status(true);
        if (!$schreib) {
            // Nichts, was sich hier schreiben liesse - die Zeile unten nennt die Felder.
        } elseif (!empty($st['kodistarted'])) {
            $m[] = sprintf(ko_t('SICH.U_ADDON_LAEUFT'), count($schreib));
        } else {
            $args = array('action=addonwrite');
            foreach ($schreib as $k => $v) {
                $args[] = escapeshellarg('a_' . $k . '=' . rawurlencode($v));
            }
            // ko_helper_json schneidet einen Kopfblock ab; bis 1.2.6 scheiterte json_decode hier an "Status: 200".
            $a = ko_helper_json(implode(' ', $args));
            if (is_array($a) && isset($a['status']) && $a['status'] === 'OK') {
                $m[] = sprintf(ko_t('SICH.U_ADDON'), count($schreib));
                if ($vom_geraet) {
                    $m[] = sprintf(ko_t('SICH.U_ADDON_SOLL'), ko_e(implode(', ', $vom_geraet)));
                }
                // Soll: was geschrieben wurde, dazu jedes Feld des Plugins, das dieses Geraet kennt.
                $pruef = $schreib;
                foreach ($asoll as $k => $v) {
                    if ((string) $v !== '' && !array_key_exists($k, $pruef)) { $pruef[$k] = (string) $v; }
                }
                $ist = ko_addon_lesen(true);
                if (!is_array($ist)) {
                    $m[] = ko_t('SICH.U_ADDON_UNGEPRUEFT');
                } else {
                    $ab = array();
                    foreach ($pruef as $k => $v) {
                        if (!isset($ist[$k]) || (string) $ist[$k] !== (string) $v) { $ab[] = $k; }
                    }
                    if ($ab) {
                        $m[] = sprintf(ko_t('SICH.U_ADDON_ABWEICHUNG'), ko_e(implode(', ', $ab)));
                    }
                }
            } else {
                $m[] = sprintf(ko_t('SICH.U_ADDON_FEHL'),
                    ko_e(is_array($a) && isset($a['reason']) ? $a['reason'] : '?'));
            }
        }
        if ($nicht) {
            $m[] = sprintf(ko_t('SICH.U_ADDON_NICHT_ERMITTELBAR'), ko_e(implode(', ', $nicht)));
        }
    }

    /* Die Codec-Lizenzen: nur auf ausdruecklichen Wunsch UND nur bei uebereinstimmender Seriennummer. Sie gelten fuer
     * genau einen Pi; auf einem zweiten LoxBerry waeren sie wertlos, und eine falsche Zeile in der config.txt merkt
     * niemand, bis der Rechner nicht mehr startet. */
    if (!empty($teile['lizenz']) && is_array($teile['lizenz'])) {
        $l = $teile['lizenz'];
        if (!$lizenz_auch) {
            $m[] = sprintf(ko_t('SICH.U_LIZENZ_UEBERGANGEN'), count(array_diff_key($l, array('serie' => 1))));
        } else {
            $st = ko_status(true);
            $hier = isset($st['piserial']) ? trim((string) $st['piserial']) : '';
            $dort = isset($l['serie']) ? (string) $l['serie'] : '';
            if ($dort === '' || $hier === '' || $hier === 'Not found') {
                $m[] = ko_t('SICH.U_LIZENZ_UNBEKANNT');
            } elseif ($hier !== $dort) {
                $m[] = sprintf(ko_t('SICH.U_LIZENZ_FREMD'), ko_e($dort), ko_e($hier));
            } else {
                $gesetzt = 0;
                foreach (array('mpeg2' => 'licmpeg2', 'vc1' => 'licvc1') as $q => $key) {
                    if (!isset($l[$q])) { continue; }
                    $grund = ko_helfer_setzen($key, $l[$q]);
                    // Gezaehlt wird, was GELANG, nicht was versucht wurde.
                    if ($grund === '') { $gesetzt++; }
                    else { $m[] = sprintf(ko_t('SICH.U_LIZENZ_FEHL'), ko_e($key), ko_e($grund)); }
                }
                // Dieselbe Klasse wie im Speichern-Zweig: eben geschaltet, also den Zustand frisch holen.
                ko_status(true);
                $m[] = sprintf(ko_t('SICH.U_LIZENZ'), $gesetzt);
            }
        }
    }
    return $m;
}

$ko_saved = false;
$ko_err = '';
$ko_note = '';
$ko_raw = '';
$ko_rawtitel = '';
$ko_beanstandungen = array();
/* X-2 (Regeln/04, Verbesserungsbau 01.10.2026): die eingetippten Werte eines
 * beanstandeten Formulars. $ko_eingaben_neu schreibt ein POST-Zweig in die
 * Einmalmeldung, $ko_eingaben liest der folgende GET daraus. Nur nach einer
 * Beanstandung, nur das eine Formular, nie Passwort oder Lizenzschluessel. */
$ko_eingaben = null;
$ko_eingaben_neu = null;

$ko_schau = require __DIR__ . '/schaubild_linie.php';
$ko_schau_felder = '<input data-role="none" type="hidden" name="ko_schaubild" value="1"><input data-role="none" type="hidden" name="activetab" value="tab-schaubild">' . ko_fmt();
if (!ko_ist_post()) { schaubild_abruf($ko_schau, $ko_schau_felder); }

/* Die Einmalmeldung des vorigen POST (Befund U1): nur beim GET, gelesen und
 * sofort geloescht - ein Neuladen zeigt sie nicht noch einmal und schickt
 * nichts erneut. */
if (!ko_ist_post()) {
    $ko_einmal = ko_einmal_lesen();
    if ($ko_einmal !== null) {
        $ko_saved          = $ko_einmal['saved'];
        $ko_note           = $ko_einmal['note'];
        $ko_err            = $ko_einmal['err'];
        $ko_beanstandungen = $ko_einmal['beanstandungen'];
        $ko_raw            = $ko_einmal['raw'];
        $ko_rawtitel       = $ko_einmal['rawtitel'];
        $ko_eingaben       = $ko_einmal['eingaben'];
    }
}

/* ============ EIN Wachposten vor allen Handlern ============
 *
 * Nicht elf Abfragen in elf Zweigen: ein Formular ohne gueltiges Merkmal wird
 * hier entwertet, danach kann kein Handler mehr greifen. Einen einzelnen
 * Handler kann man beim Erweitern vergessen, einen Wachposten am Eingang
 * nicht.
 *
 * htmlauth/ schuetzt gegen den unangemeldeten Aufruf - NICHT dagegen, dass der
 * Browser eines ANGEMELDETEN Bedieners ein Formular abschickt, das auf einer
 * fremden Seite steht. Die Anmeldung geht dabei automatisch mit.
 *
 * Verglichen wird mit hash_equals: ein einfaches == liesse sich ueber die
 * Antwortzeit Zeichen fuer Zeichen erraten.
 *
 * $_FILES wird MIT geleert - sonst kaeme der Rueckspielzweig durch. */
$ko_fmt_wert = ko_formkey();
if (ko_ist_post()) {
    $ko_mit = (isset($_POST['fmt']) && is_string($_POST['fmt'])) ? $_POST['fmt'] : '';
    if ($ko_fmt_wert === '' || !hash_equals($ko_fmt_wert, $ko_mit)) {
        $ko_err = ko_t('MELDUNG.FREMDES_FORMULAR');
        ko_log('Ein Formular ohne gueltiges Merkmal wurde abgewiesen.');
        // Den aktiven Reiter behalten - der Anwender soll die Meldung dort
        // sehen, wo er war.
        $ko_behalten = isset($_POST['activetab']) ? $_POST['activetab'] : null;
        $_POST = array();
        $_FILES = array();
        if ($ko_behalten !== null) { $_POST['activetab'] = $ko_behalten; }
    }
}

/* ---------------- Downloads: eigene Zweige, vor allem anderen ----------------
   Sie schicken eine Datei und rufen exit auf. Wer sie mit dem Speichern in ein
   Formular legte, bekaeme entweder keinen Upload oder einen Download, der das
   Speichern verschluckt. */

/* 1.2.22 (Entscheidung 1, Entwurf Gruppe 10, 2.6/3.7): "mqtt" ist die Vorlage MQTT-Befehle (ko_vorlage_mqtt_out()),
 * "vo" die TCP-Vorlage fuer bestehende Anlagen (byte-gleich). Die Eingangsvorlage (vorlage=1, VirtualInHttp)
 * ist entfallen; ein solcher Aufruf faellt durch zur Seite. K18: vor header() jeden Ausgabepuffer leeren
 * (Chromecast-Form) - sonst stuende eine Warnung aus einer eingebundenen Datei vor dem XML. */
if (ko_ist_post() && isset($_POST['vorlage']) && is_string($_POST['vorlage'])
    && in_array($_POST['vorlage'], array('vo', 'mqtt'), true)) {
    list($ko_vname, $ko_vinhalt) = ($_POST['vorlage'] === 'vo')
        ? ko_vorlage_vo() : ko_vorlage_mqtt_out();
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header('Content-Type: application/x-download');
    header('Content-Disposition: attachment; filename="' . $ko_vname . '"');
    header('Content-Length: ' . strlen($ko_vinhalt));
    echo $ko_vinhalt;
    exit;
}

if (ko_ist_post() && isset($_POST['ko_schaubild'])) {
    list($ko_schau_ok, $ko_schau_satz) = schaubild_absenden($ko_schau, $_POST);
    if ($ko_schau_ok) { $ko_note = ko_e($ko_schau_satz); } else { $ko_err = ko_e($ko_schau_satz); }
    $ko_tab = 'tab-schaubild';
}

/* Sprachansagen, eigenes Formular. Die Testansage spricht immer. */
/* 1.2.34: Testmeldung an SignalBot (Knopf unter den Sprachansagen) - wie die Testansage darunter. */
if (ko_ist_post() && isset($_POST['meld_test'])) {
    list($ko_at, $ko_ag) = ko_meld_test();
    if ($ko_at) { $ko_saved = true; } else { $ko_err = $ko_ag; }
    $ko_tab = 'tab-settings';
}
if (ko_ist_post() && isset($_POST['ansage_test'])) {
    list($ko_at, $ko_ag) = ko_ansage_test();
    if ($ko_at) { $ko_saved = true; } else { $ko_err = ko_t('ANSAGEPLUGIN.M_TEST_FEHL') . ' ' . $ko_ag; }
    $ko_tab = 'tab-settings';
}
if (ko_ist_post() && isset($_POST['ansage_speichern'])) {
    list($ko_ao, $ko_af, $ko_ah) = ko_ansage_post($_POST);
    if ($ko_af) { $ko_err = implode(' ', $ko_af); }
    elseif ($ko_ao) { $ko_saved = true; }
    else { $ko_err = ko_t('ANSAGEPLUGIN.M_FEHL'); }
    $ko_tab = 'tab-settings';
}
if (ko_ist_post() && isset($_POST['sichern'])) {
    /* 1.2.29: ueber das gemeinsame Sicherungsmodul - eine JSON-Datei mit Kopf (_hinweis, _plugin, _fassung, _stand,
     * wenn noetig _warnung mit Namen, nie Werten) und dem Inhalt wie bis 1.2.28 (ko_sicherung_json()). */
    $ko_txt = ko_sicherung_json();
    if ($ko_txt === false) {
        $ko_err = ko_t('SICH.M_NICHT_GEBAUT');
    } else {
        while (ob_get_level() > 0) { @ob_end_clean(); }   // K18 (1.2.22)
        header('Content-Type: application/x-download');
        header('Content-Disposition: attachment; filename="kodi_ng_einstellungen.json"');
        header('Content-Length: ' . strlen($ko_txt));
        echo $ko_txt;
        exit;
    }
}

if (ko_ist_post()) {

    /* ============ Einstellungen zurueckspielen ============
     *
     * 1.2.29: ueber das gemeinsame Sicherungsmodul, in jeder Linie gleich. Den Eingang prueft sicherung_eingang():
     * zuerst der Haken zurueck_ok (ohne ihn wird nichts gelesen und nichts geaendert), dann is_uploaded_file() und die
     * Groessengrenze des Moduls (bis 1.2.28 eigene Pruefung mit 64 kB). Eine Textsicherung bis 1.2.28 wandelt
     * ko_sicherung_aus_text() vorher in die JSON-Form dieser Fassung um (Entscheidung des Hausherrn 18.11.2026); jede
     * andere Datei geht unveraendert an das Modul; dass umgewandelt wurde, sagt seit Modul 1.2.11 das Modul selbst
     * (K_AUS_TEXT, Regel 21; bis dahin der eigene Satz SICH.TEXT_UMGEWANDELT). Lesen, Pruefen, Speichern, Zweitschrift
     * messen und die Protokollzeile macht sicherung_zurueckspielen(): Unbekanntes wird verworfen und mit Namen genannt, ein leerer
     * Wert laesst den bisherigen stehen, eine halb gueltige Datei aendert GAR NICHTS (alle Beanstandungen gesammelt).
     * Gespeichert wird genau der Stand, den das Modul liefert (ko_config_schreiben() zieht die Zweitschrift mit).
     * Danach zieht ko_sicherung_nachziehen() Abodatei, Autostart, Fernsteuerung, Addon-Felder und Lizenzen nach wie
     * bis 1.2.28 und sagt, was geschah. */
    if (isset($_POST['laden'])) {
        $ko_tab = 'tab-settings';
        $ko_sb = ko_sicherung_beschreibung();
        list($ko_sroh, $ko_sab) = sicherung_eingang($ko_sb, $_POST, $_FILES, 'sicherung');
        if ($ko_sab !== null) {
            $ko_sm = sicherung_meldungen($ko_sb, $ko_sab);
            $ko_err = implode(' ', $ko_sm['fehler']);
        } else {
            $ko_sroh = ko_sicherung_aus_text($ko_sroh);
            $ko_lizenz_auch = !empty($_POST['lizenz_auch']);
            $ko_sb['speichern'] = function ($neu) {
                $ok = ko_config_schreiben($neu);
                ko_config(true);
                return $ok;
            };
            $ko_sp = ko_paths();
            if ($ko_sp['home'] !== '') {
                $ko_sb['zweitschrift'] = function () use ($ko_sp) { return array($ko_sp['config'], $ko_sp['zweit']); };
            }
            $ko_sb['nachziehen'] = function ($neu, $vorher, $r) use ($ko_lizenz_auch) {
                return ko_sicherung_nachziehen($vorher, $r, $ko_lizenz_auch);
            };
            $ko_sb['log'] = function ($z) { ko_log($z); };
            $ko_sr = sicherung_zurueckspielen($ko_sb, $ko_sroh);
            $ko_sm = sicherung_meldungen($ko_sb, $ko_sr);
            if ($ko_sm['fehler']) { $ko_err = implode(' ', $ko_sm['fehler']); }
            $ko_h = $ko_sm['hinweise'];
            if ($ko_h) { $ko_note = implode(' ', $ko_h); }
            if ($ko_sr['gespeichert']) { $ko_saved = true; }
        }
    }

    /* ============ Einstellungen speichern ============ */
    if (isset($_POST['save'])) {
        $ko_cfg = ko_config();
        $ko_mangel = array();
        /* BEI EINER BEANSTANDUNG WIRD NICHTS GESPEICHERT (Entscheidung 16
         * des Hausherrn, 30.09.2026; Verbesserungsbau 01.10.2026). Bis 1.2.13
         * wurde ein falsches Feld uebersprungen und der Rest gespeichert, und
         * Lizenzschluessel und Autostart gingen sofort ueber den Helfer -
         * auch wenn daneben ein Feld beanstandet war (Bestandsmessung B,
         * 01.10.2026). Jetzt wird erst ALLES geprueft; geschrieben wird nur
         * ohne Beanstandung, und erst danach wird der Helfer gerufen.
         *
         * X-2 (Regeln/04): die eingetippten Werte reisen mit der
         * Einmalmeldung zurueck ins Formular - nur die dieses Formulars, nie
         * das Passwort und nie die Lizenzschluessel. */
        $ko_falsch = array();
        $ko_felder = array();
        foreach (array('kodi_host', 'kodi_port', 'kodi_user') as $ko_k) {
            if (!isset($_POST[$ko_k])) { continue; }
            if (!is_string($_POST[$ko_k])) {
                // Ein Feld statt einer Zeichenkette (kodi_host[]=x): bis 1.2.13
                // still uebergangen - der Rest wurde gespeichert.
                $ko_mangel[] = sprintf(ko_t('SICH.M_UNZULAESSIG'), ko_e($ko_k), '');
                $ko_falsch[] = $ko_k;
                continue;
            }
            $ko_felder[$ko_k] = ko_eingabe_text($_POST[$ko_k]);
            $ko_v = ko_wert_pruefen($ko_k, $_POST[$ko_k]);
            if ($ko_v === null) {
                $ko_mangel[] = sprintf(ko_t('SICH.M_UNZULAESSIG'), ko_e($ko_k),
                    ko_e(substr((string) $_POST[$ko_k], 0, 40)));
                $ko_falsch[] = $ko_k;
                continue;
            }
            /* STILLES ZURECHTBIEGEN IST EINE BEANSTANDUNG (Entscheidung 19,
             * 01.10.2026): "08080" wurde still zu "8080", "::1" zu "[::1]".
             * Still bleibt nur das Abschneiden von Leerraum am Rand. */
            $ko_soll = $ko_k === 'kodi_user' ? (string) $_POST[$ko_k] : trim((string) $_POST[$ko_k]);
            if ($ko_v !== $ko_soll) {
                $ko_mangel[] = sprintf(ko_t('MELDUNG.ZURECHTGEBOGEN'), ko_e($ko_k),
                    ko_e(substr($ko_soll, 0, 40)), ko_e($ko_v));
                $ko_falsch[] = $ko_k;
                continue;
            }
            $ko_cfg[$ko_k] = $ko_v;
        }
        /* DAS PASSWORT: ein leeres Feld loescht nichts (Regeln/04, 05).
         *
         * Der Browser fuellt type=password nicht vor - und seit 1.2.7 steht
         * das gespeicherte Passwort auch nicht mehr im Quelltext der Seite.
         * Bis 1.2.6 hiess "nur den Benutzernamen aendern und speichern":
         * Passwort geloescht. Geloescht wird jetzt ueber den Haken daneben.
         * Es reist nie in die Einmalmeldung (X-2). */
        if (!empty($_POST['kodi_pass_loeschen'])) {
            $ko_cfg['kodi_pass'] = '';
        } elseif (isset($_POST['kodi_pass'])
                  && (!is_string($_POST['kodi_pass']) || $_POST['kodi_pass'] !== '')) {
            $ko_v = is_string($_POST['kodi_pass']) ? ko_wert_pruefen('kodi_pass', $_POST['kodi_pass']) : null;
            if ($ko_v === null || $ko_v === '') {
                $ko_mangel[] = sprintf(ko_t('SICH.M_UNZULAESSIG'), 'kodi_pass', '***');
                $ko_falsch[] = 'kodi_pass';
            } else {
                $ko_cfg['kodi_pass'] = $ko_v;
            }
        }
        /* Haken: ein nicht angehaktes Kaestchen kommt gar nicht mit. Das ist
         * kein "unveraendert", sondern eine 0 - aber nur, wenn das Formular
         * ueberhaupt dieses Feld fuehrt. Deshalb der versteckte Begleiter
         * hat_<name>, der immer mitkommt. Der Statussender steht seit 1.2.7
         * im Reiter MQTT und hat dort seinen eigenen Handler. */
        foreach (array('rpc_ein') as $ko_k) {
            if (empty($_POST['hat_' . $ko_k])) { continue; }
            $ko_cfg[$ko_k] = empty($_POST[$ko_k]) ? '0' : '1';
            $ko_felder[$ko_k] = $ko_cfg[$ko_k];
        }

        /* Lizenzschluessel: ein leeres Feld loescht nichts. Hier wird nur
         * GEPRUEFT; an den Helfer gehen sie erst nach dem Speichern. */
        $ko_st = ko_status();
        $ko_lizenz = array();
        foreach (array('licmpeg2' => 'mpeg2lic', 'licvc1' => 'vc1lic') as $ko_key => $ko_feld) {
            if (!isset($_POST[$ko_key])) { continue; }
            if (!is_string($_POST[$ko_key])) {
                $ko_mangel[] = sprintf(ko_t('SICH.M_UNZULAESSIG'), ko_e($ko_key), '');
                $ko_falsch[] = $ko_key;
                continue;
            }
            $ko_lneu = trim((string) $_POST[$ko_key]);
            if ($ko_lneu === '') { continue; }
            if ($ko_lneu === (string) (isset($ko_st[$ko_feld]) ? $ko_st[$ko_feld] : '')) { continue; }
            if (!preg_match('/^[A-Za-z0-9._-]{1,32}$/', $ko_lneu)) {
                $ko_mangel[] = sprintf(ko_t('SICH.M_UNZULAESSIG'), ko_e($ko_key), ko_e(substr($ko_lneu, 0, 40)));
                $ko_falsch[] = $ko_key;
                continue;
            }
            $ko_lizenz[$ko_key] = $ko_lneu;
        }
        $ko_soll_auto = null;
        if (isset($_POST['hat_kodiautostart'])) {
            $ko_soll_auto = empty($_POST['kodiautostart']) ? '0' : '1';
            $ko_felder['kodiautostart'] = $ko_soll_auto;
        }

        if ($ko_mangel) {
            $ko_beanstandungen = $ko_mangel;
            $ko_eingaben_neu = array('formular' => 'settings', 'felder' => $ko_felder,
                                     'falsch' => array_values(array_unique($ko_falsch)));
            ko_log('Einstellungen NICHT gespeichert (' . count($ko_mangel) . ' Beanstandung(en): '
                 . implode(', ', array_unique($ko_falsch)) . '); der Helfer wurde nicht gerufen.');
        } elseif (!ko_config_schreiben($ko_cfg)) {
            $ko_err = sprintf(ko_t('MELDUNG.SCHREIBFEHLER'), ko_e(ko_paths()['config']))
                . ' ' . ko_t('MELDUNG.HELFER_NICHT_GERUFEN');
        } else {
            $ko_saved = true;
            ko_config(true);
            ko_log('Konfiguration gespeichert.');
            /* Erst jetzt der Helfer - und seine Antwort lesen. Scheitert er,
             * steht das als Fehler da; die Einstellungen sind gespeichert. */
            $ko_helfer_fehl = array();
            foreach ($ko_lizenz as $ko_key => $ko_lneu) {
                $ko_grund = ko_helfer_setzen($ko_key, $ko_lneu);
                if ($ko_grund === '') {
                    ko_log('Lizenzschluessel ' . $ko_key . ' gesetzt.');
                } else {
                    $ko_helfer_fehl[] = sprintf(ko_t('MELDUNG.HELFER_ABGELEHNT'), ko_e($ko_key), ko_e($ko_grund));
                    ko_log('Lizenzschluessel ' . $ko_key . ' NICHT gesetzt: ' . $ko_grund);
                }
            }
            if ($ko_soll_auto !== null) {
                // Nur schalten, wenn sich etwas aendert - und die Antwort lesen.
                $ko_ist_auto = ko_status();
                if (!isset($ko_ist_auto['kodiautostart'])
                    || (string) (int) $ko_ist_auto['kodiautostart'] !== $ko_soll_auto) {
                    $ko_grund = ko_helfer_setzen('kodiautostart', $ko_soll_auto);
                    if ($ko_grund !== '') {
                        $ko_helfer_fehl[] = sprintf(ko_t('MELDUNG.HELFER_ABGELEHNT'), 'kodiautostart', ko_e($ko_grund));
                    }
                }
            }
            if ($ko_helfer_fehl) { $ko_err = implode(' ', $ko_helfer_fehl); }
        }

        /* DEN ZUSTAND FRISCH HOLEN.
         *
         * ko_status() merkt sich seine Antwort. In diesem Zweig sind gerade
         * der Autostart und womoeglich die Codec-Lizenzen geschaltet worden -
         * ohne diese Zeile zeigte die Seite danach den Stand von VORHER:
         * gemessen stand die Kachel auf "Autostart aus", das Kaestchen ohne
         * Haken und die Pruefzeile auf "nein", waehrend der Helfer sehr wohl
         * geschaltet hatte. Der Anwender hakt dann erneut an und schaltet
         * damit wieder zurueck. */
        ko_status(true);
    }

    /* ============ MQTT speichern ============ */
    if (isset($_POST['mqtt_save'])) {
        /* Seit 1.2.7 fuehrt dieses Formular ALLE MQTT-Einstellungen: Thema,
         * Statussender und seinen Takt (Regeln/04, "MQTT wohnt vollstaendig
         * im Reiter MQTT"). Bis 1.2.6 standen Sender und Takt im Reiter
         * Einstellungen. Bei einer Beanstandung wird NICHTS gespeichert und
         * nichts abgeraeumt (Entscheidung 16, Verbesserungsbau 01.10.2026 -
         * bis 1.2.13 wurde uebernommen, was durchging); die eingetippten
         * Werte stehen danach wieder im Formular (X-2). */
        $ko_cfg = ko_config();
        $ko_mangel = array();
        $ko_falsch = array();
        $ko_felder = array();
        // Der Stand VOR dem Speichern - fuer das Abraeumen unten (M2, M3).
        $ko_praefix_vorher = $ko_cfg['mqtt_topic'] !== '' ? (string) $ko_cfg['mqtt_topic'] : 'kodi';
        $ko_sender_vorher = (string) $ko_cfg['sender_ein'];
        foreach (array('mqtt_topic', 'sender_takt') as $ko_k) {
            if (!isset($_POST[$ko_k])) { continue; }
            if (is_string($_POST[$ko_k])) { $ko_felder[$ko_k] = ko_eingabe_text($_POST[$ko_k]); }
            $ko_v = is_string($_POST[$ko_k]) ? ko_wert_pruefen($ko_k, $_POST[$ko_k]) : null;
            if ($ko_v === null) {
                $ko_gezeigt = is_string($_POST[$ko_k]) ? substr($_POST[$ko_k], 0, 40) : '';
                $ko_mangel[] = sprintf(ko_t('SICH.M_UNZULAESSIG'), ko_e($ko_k), ko_e($ko_gezeigt));
                $ko_falsch[] = $ko_k;
                continue;
            }
            // Entscheidung 19: "0300" wurde still zu "300" - jetzt beanstandet.
            if ($ko_v !== trim((string) $_POST[$ko_k])) {
                $ko_mangel[] = sprintf(ko_t('MELDUNG.ZURECHTGEBOGEN'), ko_e($ko_k),
                    ko_e(substr(trim((string) $_POST[$ko_k]), 0, 40)), ko_e($ko_v));
                $ko_falsch[] = $ko_k;
                continue;
            }
            $ko_cfg[$ko_k] = $ko_v;
        }
        if (!empty($_POST['hat_sender_ein'])) {
            $ko_cfg['sender_ein'] = empty($_POST['sender_ein']) ? '0' : '1';
            $ko_felder['sender_ein'] = $ko_cfg['sender_ein'];
        }
        /* 1.2.22 (Entwurf 3.5, E2): die beiden Haken der Befehlsbruecke (hat_*-Muster wie sender_ein). */
        foreach (array('befehle_mqtt_ein', 'befehle_mqtt_steuern') as $ko_k) {
            if (empty($_POST['hat_' . $ko_k])) { continue; }
            $ko_cfg[$ko_k] = empty($_POST[$ko_k]) ? '0' : '1';
            $ko_felder[$ko_k] = $ko_cfg[$ko_k];
        }
        /* Eigener Fund F4: mit "Befehle ueber MQTT annehmen" muss das Praefix auch fuer die Bruecke gelten
         * (je Ebene nur Buchstaben, Ziffern, _ und -; kein Punkt). Sonst Beanstandung, nichts gespeichert
         * (Entscheidung 16). Das Werte-Praefix allein bleibt mit Punkt erlaubt. */
        if ((string) $ko_cfg['befehle_mqtt_ein'] === '1' && !in_array('mqtt_topic', $ko_falsch, true)) {
            ko_bruecke_laden();
            if (!ko_praefix_befehle_gueltig(ko_praefix($ko_cfg))) {
                $ko_mangel[] = sprintf(ko_t('BEFEHL.M_PRAEFIX'), ko_e(ko_praefix($ko_cfg)));
                $ko_falsch[] = 'mqtt_topic';
            }
        }
        /* 1.2.34 (Entscheidung des Hausherrn 23.11.2026 "Nur gemeinsame Bereiche", Regeln/07): kein Praefix auf einem
         * gemeinsamen Bereich unter haus/ - nur hier und beim Zurueckspielen, nicht in der Pruefung beim Lesen der
         * Konfiguration: ein schon gespeichertes bleibt in Betrieb, der Reiter Test meldet es. */
        if (!in_array('mqtt_topic', $ko_falsch, true) && isset($_POST['mqtt_topic'])
            && hb_bereich(ko_praefix($ko_cfg)) !== '' && ko_praefix($ko_cfg) !== $ko_praefix_vorher) {   // nur NEUE Eingaben: ein schon gespeichertes Praefix sperrt das Speichern
            // des Reiters nicht (Regeln/07; Bauart Einspeisebremse 0.9.25)
            $ko_mangel[] = sprintf(ko_t('HAUSBEREICH.FEHLER'), ko_e(ko_praefix($ko_cfg)),
                ko_e(hb_bereich(ko_praefix($ko_cfg))));
            $ko_falsch[] = 'mqtt_topic';
        }
        if ($ko_mangel) {
            $ko_beanstandungen = $ko_mangel;
            $ko_eingaben_neu = array('formular' => 'mqtt', 'felder' => $ko_felder,
                                     'falsch' => array_values(array_unique($ko_falsch)));
            ko_log('MQTT-Einstellungen NICHT gespeichert (' . count($ko_mangel) . ' Beanstandung(en): '
                 . implode(', ', array_unique($ko_falsch)) . ').');
        } elseif (ko_config_schreiben($ko_cfg)) {
            $ko_saved = true;
            ko_config(true);
            ko_log('MQTT-Einstellungen gespeichert (Statussender ' . $ko_cfg['sender_ein'] . ').');
            /* KODI-c1: die Abodatei folgt dem Praefix sofort, nicht erst beim
             * naechsten Cron-Lauf. */
            list($ko_abo_stand, , $ko_abo_datei) = ko_abodatei_nachfuehren();
            if ($ko_abo_stand === 0) {
                $ko_err = sprintf(ko_t('MQTT.M_ABODATEI_FEHL'), ko_e($ko_abo_datei));
            }
            /* ZURUECKBEHALTENE THEMEN ABRAEUMEN (Befunde M2, M3, 29.09.2026).
             * Wer den Statussender ausschaltet, will keine Themen im Broker
             * haben; bis 1.2.11 blieben dienst, autostart, wiedergabe und titel
             * trotzdem bis zur Deinstallation stehen - ohne Lebenszeichen
             * daneben. Wer das Praefix wechselt, liess die Zustaende unter dem
             * alten stehen, auch ueber die Deinstallation hinaus, die nur das
             * eingestellte Praefix raeumt. Geraeumt wird wie dort, nur die
             * Themen des Plugins (das Addon sendet selbst), unter dem ALTEN
             * Praefix, mit Nachfrage beim Broker; das Ergebnis steht in der
             * Meldung. */
            $ko_praefix_neu = $ko_cfg['mqtt_topic'] !== '' ? (string) $ko_cfg['mqtt_topic'] : 'kodi';
            $ko_anlass = array();
            if ($ko_praefix_neu !== $ko_praefix_vorher) {
                $ko_anlass[] = sprintf(ko_t('MQTT.M_ANLASS_PRAEFIX'),
                    '<span class="sm-mono">' . ko_e(addcslashes($ko_praefix_vorher, "\0..\37\177")) . '</span>',
                    '<span class="sm-mono">' . ko_e($ko_praefix_neu) . '</span>');
            }
            if ($ko_sender_vorher === '1' && (string) $ko_cfg['sender_ein'] !== '1') {
                $ko_anlass[] = ko_t('MQTT.M_ANLASS_SENDER');
            }
            if ($ko_anlass) {
                list($ko_leer_ok, $ko_leer_text) = ko_mqtt_leeren_meldung($ko_praefix_vorher);
                $ko_leer_text = implode(' ', $ko_anlass) . ' ' . $ko_leer_text;
                if ($ko_leer_ok) {
                    $ko_note = $ko_note !== '' ? $ko_note . ' ' . $ko_leer_text : $ko_leer_text;
                } else {
                    $ko_err = $ko_err !== '' ? $ko_err . ' ' . $ko_leer_text : $ko_leer_text;
                }
            }
            /* 1.2.22 (Entwurf 3.5): die Bruecke sofort starten bzw. anhalten (sonst der Waechter in cron.01min
             * binnen 60 s); bei gewechseltem Praefix neu starten (neues Abo). */
            $ko_bs = ko_bruecke_satz(ko_bruecke_schalten($ko_praefix_neu !== $ko_praefix_vorher));
            if ($ko_bs !== '') { $ko_note = $ko_note !== '' ? $ko_note . ' ' . $ko_bs : $ko_bs; }
        } else {
            $ko_err = sprintf(ko_t('MELDUNG.SCHREIBFEHLER'), ko_e(ko_paths()['config']));
        }
        $ko_tab = 'tab-mqtt';
    }

    /* ============ Kodis Fernsteuerung aus dem Heimnetz (1.2.22, Entwurf 3.6, E4) ============
     * Erst speichern, dann der Helfer (advnetz) - und seine Antwort lesen. Scheitert er, ist der Haken
     * gespeichert, und postroot.sh setzt den Wert beim naechsten Einspielen. Wirkt nach Kodis Neustart. */
    if (isset($_POST['netz_save'])) {
        $ko_tab = 'tab-loxone';
        if (!empty($_POST['hat_fernsteuerung_netz_ein'])) {
            $ko_cfg = ko_config();
            $ko_cfg['fernsteuerung_netz_ein'] = empty($_POST['fernsteuerung_netz_ein']) ? '0' : '1';
            if (!ko_config_schreiben($ko_cfg)) {
                $ko_err = sprintf(ko_t('MELDUNG.SCHREIBFEHLER'), ko_e(ko_paths()['config']));
            } else {
                $ko_saved = true;
                ko_config(true);
                ko_log('Fernsteuerung aus dem Heimnetz: ' . $ko_cfg['fernsteuerung_netz_ein'] . ' gespeichert.');
                $ko_grund = ko_netz_setzen($ko_cfg['fernsteuerung_netz_ein']);
                if ($ko_grund === '') {
                    $ko_note = ko_t($ko_cfg['fernsteuerung_netz_ein'] === '1' ? 'LOX.M_NETZ_AUF' : 'LOX.M_NETZ_ZU');
                } else {
                    $ko_err = sprintf(ko_t('LOX.M_NETZ_FEHL'), ko_e($ko_grund));
                }
            }
        }
    }

    /* ============ Die Addon-Einstellungen setzen ============ */
    if (isset($_POST['addonschreiben'])) {
        $ko_tab = 'tab-mqtt';
        $ko_soll = ko_addon_soll();
        $ko_leer = array();
        foreach ($ko_soll as $ko_k => $ko_v) { if ($ko_v === '') { $ko_leer[] = $ko_k; } }
        if ($ko_leer) {
            /* Fail closed: was wir selbst nicht wissen, schreiben wir nicht.
             * Eine geratene IP im Addon waere schlimmer als gar keine - das
             * Addon sendete dann ins Leere, und die Oberflaeche behauptete,
             * es sei eingerichtet. */
            $ko_err = sprintf(ko_t('ADDON.M_UNVOLLSTAENDIG'), ko_e(implode(', ', $ko_leer)));
        } else {
            $ko_st = ko_status(true);
            $ko_lief = !empty($ko_st['kodistarted']);
            $ko_anhalten = !empty($_POST['addon_anhalten']);
            if ($ko_lief && !$ko_anhalten) {
                $ko_err = ko_t('ADDON.M_LAEUFT');
            } else {
                if ($ko_lief) { ko_helper('action=service key=kodi value=stop'); }
                $ko_args = array('action=addonwrite');
                foreach ($ko_soll as $ko_k => $ko_v) {
                    $ko_args[] = escapeshellarg('a_' . $ko_k . '=' . rawurlencode($ko_v));
                }
                /* ko_helper_json, nicht json_decode(ko_helper()): unter sudo
                 * schrieb der Helfer bis 1.2.6 "Status: 200 OK" und
                 * Content-Type VOR das JSON (gemessen am Geraet 17.09.2026),
                 * json_decode lieferte null, und dieser Knopf meldete immer
                 * einen Fehler - auch wenn geschrieben war. */
                $ko_a = ko_helper_json(implode(' ', $ko_args));
                $ko_ok = is_array($ko_a) && isset($ko_a['status']) && $ko_a['status'] === 'OK';
                /* Und die WIRKUNG messen, nicht den Rueckgabewert glauben:
                 * gleich noch einmal lesen und vergleichen. */
                /* Das true umgeht den Zwischenspeicher: ohne es antwortete
                 * der Stand von VOR dem Schreiben, und die Probe saehe
                 * immer gleich aus - egal ob etwas ankam. */
                $ko_ist = ko_addon_lesen(true);
                $ko_ab = array();
                if (is_array($ko_ist)) {
                    foreach ($ko_soll as $ko_k => $ko_v) {
                        if (!isset($ko_ist[$ko_k]) || (string) $ko_ist[$ko_k] !== (string) $ko_v) {
                            $ko_ab[] = $ko_k;
                        }
                    }
                }
                /* DEN START NACHMESSEN (Befund K6, 29.09.2026) - wie beim
                 * Dienstknopf unten. Bis 1.2.11 wurde die Antwort verworfen und
                 * "wieder gestartet" gemeldet, auch wo Kodi ohne Grafiktreiber
                 * gar nicht startet. */
                $ko_start_gelungen = true;
                $ko_start_text = '';
                if ($ko_lief) {
                    ko_helper('action=service key=kodi value=start');
                    sleep(3);
                    $ko_st_neu = ko_status(true);
                    $ko_start_gelungen = !empty($ko_st_neu['kodistarted']);
                    $ko_start_text = ko_dienst_text($ko_st_neu, ko_dienst_lage(true));
                }
                if (!$ko_ok) {
                    $ko_err = sprintf(ko_t('ADDON.M_FEHL'),
                        ko_e(is_array($ko_a) && isset($ko_a['reason']) ? $ko_a['reason'] : '?'));
                } elseif (!is_array($ko_ist)) {
                    $ko_note = ko_t('ADDON.M_GESCHRIEBEN_UNGEPRUEFT');
                } elseif ($ko_ab) {
                    $ko_err = sprintf(ko_t('ADDON.M_NACHGEMESSEN_ABWEICHUNG'), ko_e(implode(', ', $ko_ab)));
                } else {
                    $ko_note = sprintf(ko_t('ADDON.M_OK'), count($ko_soll))
                        . ($ko_lief && $ko_start_gelungen ? ' ' . ko_t('ADDON.M_NEUGESTARTET') : '');
                    ko_log('Addon-Einstellungen gesetzt (' . count($ko_soll) . ' Felder).');
                }
                if (!$ko_start_gelungen) {
                    $ko_start_fehl = sprintf(ko_t('ADDON.M_START_FEHL'), '<b>' . ko_e($ko_start_text) . '</b>');
                    $ko_err = $ko_err !== '' ? $ko_err . ' ' . $ko_start_fehl : $ko_start_fehl;
                }
            }
        }
    }

    /* ============ Nur das Thema im Addon angleichen (KODI-b1) ============
     * Verbesserungsbau 01.10.2026. Nach einem Praefixwechsel sendete das
     * Addon weiter unter dem alten Thema; bis 1.2.13 sagte die Meldung nur,
     * dass es nicht von selbst folgt. Geschrieben wird allein a_mqtt_topic -
     * addonwrite laesst alle anderen Felder stehen. Sperre, Nachmessung und
     * Startnachweis wie beim Knopf "Addon-Einstellungen setzen". */
    if (isset($_POST['addonthema'])) {
        $ko_tab = 'tab-mqtt';
        $ko_cfg_t = ko_config();
        $ko_thema = $ko_cfg_t['mqtt_topic'] !== '' ? (string) $ko_cfg_t['mqtt_topic'] : 'kodi';
        if (ko_wert_pruefen('mqtt_topic', $ko_thema) !== $ko_thema) {
            $ko_err = sprintf(ko_t('ADDON.M_THEMA_PRAEFIX'),
                '<span class="sm-mono">' . ko_e(addcslashes($ko_thema, "\0..\37\177")) . '</span>');
        } else {
            $ko_st = ko_status(true);
            $ko_lief = !empty($ko_st['kodistarted']);
            $ko_anhalten = !empty($_POST['addon_anhalten']);
            if ($ko_lief && !$ko_anhalten) {
                $ko_err = ko_t('ADDON.M_LAEUFT');
            } else {
                if ($ko_lief) { ko_helper('action=service key=kodi value=stop'); }
                $ko_a = ko_helper_json('action=addonwrite '
                    . escapeshellarg('a_mqtt_topic=' . rawurlencode($ko_thema)));
                $ko_ok = is_array($ko_a) && isset($ko_a['status']) && $ko_a['status'] === 'OK';
                // Die WIRKUNG messen, am Zwischenspeicher vorbei.
                $ko_ist = ko_addon_lesen(true);
                $ko_start_gelungen = true;
                $ko_start_text = '';
                if ($ko_lief) {
                    ko_helper('action=service key=kodi value=start');
                    sleep(3);
                    $ko_st_neu = ko_status(true);
                    $ko_start_gelungen = !empty($ko_st_neu['kodistarted']);
                    $ko_start_text = ko_dienst_text($ko_st_neu, ko_dienst_lage(true));
                }
                if (!$ko_ok) {
                    $ko_err = sprintf(ko_t('ADDON.M_FEHL'),
                        ko_e(is_array($ko_a) && isset($ko_a['reason']) ? $ko_a['reason'] : '?'));
                } elseif (!is_array($ko_ist)) {
                    $ko_note = ko_t('ADDON.M_GESCHRIEBEN_UNGEPRUEFT');
                } elseif (!isset($ko_ist['mqtt_topic']) || (string) $ko_ist['mqtt_topic'] !== $ko_thema) {
                    $ko_err = sprintf(ko_t('ADDON.M_NACHGEMESSEN_ABWEICHUNG'), 'mqtt_topic');
                } else {
                    $ko_note = sprintf(ko_t('ADDON.M_THEMA_OK'), '<span class="sm-mono">' . ko_e($ko_thema) . '</span>')
                        . ($ko_lief && $ko_start_gelungen ? ' ' . ko_t('ADDON.M_NEUGESTARTET') : '');
                    ko_log('Addon-Thema auf ' . $ko_thema . ' angeglichen.');
                }
                if (!$ko_start_gelungen) {
                    $ko_start_fehl = sprintf(ko_t('ADDON.M_START_FEHL'), '<b>' . ko_e($ko_start_text) . '</b>');
                    $ko_err = $ko_err !== '' ? $ko_err . ' ' . $ko_start_fehl : $ko_start_fehl;
                }
            }
        }
    }

    /* ============ Dienst steuern ============ */
    if (isset($_POST['service']) && is_string($_POST['service'])) {
        $ko_was = (string) $_POST['service'];
        /* Aus einem ausgepackten Archiv (ko_paths(), Archivmodus) geht kein
         * Befehl an einen Kodi-Dienst: der Helfer wird dort nicht gerufen, und
         * "geschickt" waere eine Falschmeldung (Fall A8). */
        if (ko_paths()['home'] === '' && in_array($ko_was, array('start', 'stop', 'restart'), true)) {
            $ko_err = ko_t('MELDUNG.ARCHIV_KEIN_BEFEHL');
            $ko_was = '';
        }
        if (in_array($ko_was, array('start', 'stop', 'restart'), true)) {
            ko_helper('action=service key=kodi value=' . $ko_was);
            ko_log('Dienst: ' . $ko_was);
            /* Nicht der Rueckmeldung des Klicks glauben - nachsehen, was der
             * Dienst danach WIRKLICH tut. Kodi stuerzt ohne Grafiktreiber
             * erst nach ein, zwei Sekunden ab; deshalb kurz warten, bevor
             * gemessen wird - sonst steht "laeuft" da, und eine Minute spaeter
             * ist es falsch. */
            if ($ko_was !== 'stop') { sleep(3); }
            $ko_st = ko_status(true);
            $ko_dl = ko_dienst_lage(true);
            $ko_note = sprintf(ko_t('MELDUNG.BEFEHL_GESCHICKT'), '<b>' . ko_e($ko_was) . '</b>',
                '<b>' . ko_e(ko_dienst_text($ko_st, $ko_dl)) . '</b>');
        }
        $ko_tab = 'tab-settings';
    }

    /* ============ Test-Ereignis an MQTT ============ */
    if (isset($_POST['mqtttest'])) {
        $ko_st = ko_status();
        /* Das Test-Ereignis sendet NIE retained (letztes Argument true): es
         * kommt aus einem Knopfdruck, auch bei ausgeschaltetem Statussender,
         * und niemand frischt es danach auf. Bis 1.2.9 blieben dienst und
         * autostart davon fuer immer im Broker stehen (Fall R19). */
        list($ko_n, $ko_meldung, $ko_versucht) = ko_mqtt_publish(array(
            'dienst'      => isset($ko_st['kodistarted']) ? (int) $ko_st['kodistarted'] : null,
            'autostart'   => isset($ko_st['kodiautostart']) ? (int) $ko_st['kodiautostart'] : null,
            'zeitstempel' => time(),
        ), false, array(), true);
        /* Die Meldung nennt den WIRKLICHEN Grund. Bis 1.2.6 wurde er
         * verworfen, und der Text behauptete immer "UDP-Eingang nicht
         * gesetzt" - auch wenn der gesetzt war und nur der Socket scheiterte. */
        if ($ko_n > 0 && $ko_n === $ko_versucht) {
            $ko_note = sprintf(ko_t('MELDUNG.MQTT_GESENDET'), $ko_n,
                '<span class="sm-mono">' . ko_e(ko_config()['mqtt_topic']) . '/</span>');
        } elseif ($ko_meldung === 'kein UDP-Eingang') {
            $ko_err = ko_t('MELDUNG.MQTT_NICHT_GESENDET');
        } else {
            $ko_err = sprintf(ko_t('MELDUNG.MQTT_TEILWEISE'), (int) $ko_n, (int) $ko_versucht, ko_e($ko_meldung));
        }
        $ko_tab = 'tab-test';
    }

    /* ============ Die uebrigen Aktionen des Reiters Test ============ */
    if (isset($_POST['test']) && is_string($_POST['test'])) {
        list($ko_rawtitel, $ko_raw) = ko_test_aktion((string) $_POST['test']);
        $ko_tab = 'tab-test';
    }

    /* ============ Protokoll leeren ============ */
    if (isset($_POST['clearlog'])) {
        $ko_logdatei = ko_paths()['log'];
        if (!is_dir(dirname($ko_logdatei))) { @mkdir(dirname($ko_logdatei), 0775, true); }
        // Den Erfolg pruefen: sonst stehen die alten Zeilen da, und niemand
        // sagt warum (bis 1.2.6).
        if (@file_put_contents($ko_logdatei,
                '[' . date('Y-m-d H:i:s') . "] Protokoll geleert (Admin-Oberflaeche)\n") === false) {
            $ko_err = sprintf(ko_t('LOG.M_NICHT_GELEERT'), ko_e($ko_logdatei));
        } else {
            $ko_note = ko_t('LOG.M_GELEERT');
        }
        $ko_tab = 'tab-log';
    }

    /* ============ PRG: jeder POST endet mit einer Umleitung (Befund U1) ============
     * 303 auf den Reiter, in dem der Handler stand; das Ergebnis geht als
     * Einmalmeldung mit. Die beiden Downloads oben rufen vorher exit auf und
     * bleiben unmittelbar. Laesst sich die Einmalmeldung nicht ablegen, wird
     * die Seite wie bisher ohne Umleitung gezeigt - sonst ginge die Meldung
     * verloren; das steht dann im Protokoll. */
    if (ko_einmal_schreiben(array(
            'saved' => $ko_saved, 'note' => $ko_note, 'err' => $ko_err,
            'beanstandungen' => array_values($ko_beanstandungen),
            'eingaben' => $ko_eingaben_neu,
            'raw' => $ko_raw, 'rawtitel' => $ko_rawtitel))) {
        header('Location: index.php?form=' . substr($ko_tab, 4), true, 303);
        exit;
    }
    ko_log('Die Einmalmeldung liess sich nicht ablegen - die Seite wurde ohne Umleitung gezeigt.');
}

/* Fehlende Schluessel EINMAL in die Datei schreiben - danach heisst "fehlt"
 * nie mehr "gilt als Vorgabe". */
ko_cfg_vervollstaendigen();

$ko_cfg  = ko_config(true);
$ko_st   = ko_status();
$ko_gw   = ko_mqtt_gateway_info();
$ko_gwf  = ($ko_gw === null) ? 0 : (int) $ko_gw['fassung'];
$ko_port = ko_mqtt_port();
/* KODI-c1: traegt die Abodatei das Abo? Nur nachsehen - geschrieben wird beim
 * Speichern, nach dem Zurueckspielen und im Cron. */
$ko_abo = ko_abodatei_nachfuehren(false);
$ko_abo_satz = sprintf(ko_t('MQTT.ABO_DATEI_JA'),
    '<span class="sm-mono">' . ko_e($ko_cfg['mqtt_topic'] !== '' ? $ko_cfg['mqtt_topic'] : 'kodi') . '/#</span>',
    '<span class="sm-mono">' . ko_e($ko_abo[2]) . '</span>');
$ko_abo_nein = sprintf(ko_t('MQTT.ABO_DATEI_NEIN'), '<span class="sm-mono">' . ko_e($ko_abo[2]) . '</span>');
$ko_p    = ko_paths();

$ko_frame = class_exists('LBWeb', false);
/* K18 (1.2.22): der Hilfelink zeigt auf die Plugin-Seite im LoxBerry-Wiki (am 01.10.2026 angelegt, am 23.10.
 * geoeffnet: "Kodi NG"), nicht mehr auf die Startseite. */
require_once __DIR__ . '/fassung.php';   // Fassung im Titel: gemeinsames Stueck fassung.php (21.11.2026)
if ($ko_frame) { LBWeb::lbheader(plugin_kopftitel(ko_t('ALLG.TITEL'), __DIR__), 'https://wiki.loxberry.de/plugins/kodi_ng/start', 'help.html'); }
/* NICHT hier maskieren: beide Verwendungsstellen schicken den Wert ohnehin
 * durch ko_e(). Doppelt maskiert stand ohne Host-Kopfzeile woertlich
 * "tcp://&lt;loxberry-ip&gt;:9090" auf dem Bildschirm - gemessen. */
$ko_host = ko_sicht_wirt();
if ($ko_host === '') { $ko_host = '<loxberry-ip>'; }
/* Der Verweis auf Kodis Weboberflaeche - EINMAL ermittelt, an zwei Stellen
 * angeboten (Reiter Einstellungen bei der Adresse, Reiter Test unter
 * "Ansehen"). Er zeigt die GESPEICHERTE Adresse, nicht die im Eingabefeld:
 * was noch nicht gespeichert ist, gilt fuer Kodi auch nicht. Ist sie leer,
 * wird kein Knopf angeboten - einer ins Leere ist schlimmer als keiner. */
$ko_weburl = ko_kodi_url();
?>
<style>
/* Hausstandard: eigener Behaelter, kein Schattenwurf, Reiter im Fluss.
   Uebernommen aus VORLAGE_hausstandard.css.html. Bis 1.1.9 fuehrte diese
   Datei einen eigenen Dialekt (sm-pane statt sm-seite, sm-small statt
   sm-hilfe, ein eigenes sm-alert-System) - damit griffen die Proben des
   Hausstandards hier ins Leere. */
.sm-wrap { max-width: 980px; margin: 0 auto; font-family: -apple-system, 'Segoe UI', Roboto, sans-serif; color: #333; }
.sm-wrap, .sm-wrap *, .sm-tabs, .sm-tabs * { text-shadow: none !important; }
.sm-wrap h2 { color: #6dac20; margin: 24px 0 10px; font-size: 1.15em; border-bottom: 2px solid #e0e0e0; padding-bottom: 6px; }
.sm-wrap h3 { color: #4f7d17; font-size: 1.0em; font-weight: 700; margin: 16px 0 2px; }
.sm-tabs { display: flex; gap: 4px; margin: 14px 0 0; border-bottom: 2px solid #6dac20; flex-wrap: wrap; }
.sm-tab { background: #eee; border: 1px solid #ccc; border-bottom: 0; border-radius: 8px 8px 0 0;
          padding: 9px 18px; font-size: 0.95em; color: #444 !important; text-decoration: none; display: inline-block; }
.sm-tab.sm-active { background: #6dac20; color: #fff !important; border-color: #6dac20; font-weight: 600; }
.sm-feld { margin: 14px 0; }
.sm-feld > label { display: block; font-weight: 600; font-size: 0.9em; color: #555; margin: 0 0 4px; }
/* Bedienelemente werden von jQuery Mobile umgebaut und bekommen einen eigenen
   Behaelter. Begrenzt man das Feld selbst, bleibt der Behaelter breit - man
   sieht ein schmales Feld in einem breiten weissen Kasten. Und beim
   Auswahlfeld liegt das unsichtbare <select> ueber dem Knopf und faengt die
   Klicks ab; wer es gestaltet, schiebt es weg. Deshalb wird ausschliesslich
   der Behaelter begrenzt. */
.sm-feld .ui-input-text, .sm-feld .ui-select, .sm-feld .ui-textinput { max-width: 520px; }
.sm-feld .ui-input-text input, .sm-feld .ui-input-text textarea { font-size: 0.95em; }
.sm-hilfe { font-size: 0.85em; color: #555; margin: 4px 0 0; max-width: 640px; }
.sm-step { border: 1px solid #ddd; border-left: 4px solid #6dac20; background: #fafafa;
    border-radius: 6px; padding: 12px 14px; margin: 12px 0; font-size: 0.92em; line-height: 1.5; }
.sm-tbl { border-collapse: collapse; width: 100%; margin: 8px 0; font-size: 0.9em; }
.sm-tbl th, .sm-tbl td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; vertical-align: top; }
.sm-tbl th { background: #eef3e6; font-weight: 600; }
.sm-mono { font-family: Consolas, "Courier New", monospace; background: #f0f0f0;
    padding: 1px 4px; border-radius: 3px; font-size: 0.94em; word-break: break-all; }
.sm-pre { background: #f4f4f4; border: 1px solid #ccc; padding: 10px; font-size: 0.85em;
    overflow: auto; margin: 8px 0; white-space: pre-wrap; max-height: 480px; }
.sm-knopfreihe { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0 4px; align-items: stretch; }
.sm-knopfreihe form { margin: 0; display: flex; flex-wrap: wrap; gap: 10px; max-width: 100%; }
.sm-knopfreihe form > label, .sm-knopfreihe form > input { align-self: center; }
@media (max-width: 640px) {
    .sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn { min-width: 0; max-width: 100%; box-sizing: border-box; white-space: normal; flex-shrink: 1; }
    .sm-wrap select[data-role], .sm-wrap textarea[data-role], .sm-wrap input[data-role] { max-width: 100%; box-sizing: border-box; }
    .sm-wrap label { white-space: normal; }
    .sm-wrap code, .sm-wrap .sm-mono { overflow-wrap: anywhere; }
}
/* LoxBerry bringt jQuery Mobile mit. Das formatiert JEDES <button> mit eigenem
   Hintergrund UND eigenen Hover-Regeln. Ohne !important steht weisse Schrift
   auf hellgrauem Grund - und beim Ueberfahren weiss auf weiss. Die
   Hover-Farben unten sind kein Feinschliff, sondern Pflicht: fehlen sie, kommt
   der Hover-Zustand vom Rahmen und ist unlesbar. */
.sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn {
    flex: 0 0 auto; min-width: 250px; text-align: center; display: inline-flex;
    align-items: center; justify-content: center; line-height: 1.25;
    padding: 10px 14px !important; border-radius: 6px !important;
    color: #fff !important; text-decoration: none !important; font-size: 0.92em;
    border: 0 !important; cursor: pointer; font-weight: 600 !important;
    text-shadow: none !important; box-shadow: none !important;
    opacity: 1 !important; margin: 0 !important; width: auto !important; }
/* Statuskacheln — bewusst ein anderer Name als sm-knopfreihe.
   Beide zu verwechseln hat am 26.07.2026 die Statusanzeige zerlegt. */
.sm-kacheln { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0; }
.sm-kachel { border: 1px solid #ddd; border-radius: 10px; padding: 10px 14px; min-width: 130px; }
.sm-kachel b { display: block; font-size: 1.35em; color: #33691e; }
.sm-legende { display: flex; flex-wrap: wrap; gap: 14px; margin: 10px 0 2px; font-size: 0.86em; color: #555; }
.sm-legende span { display: inline-flex; align-items: center; gap: 6px; }
.sm-punkt { width: 13px; height: 13px; border-radius: 3px; display: inline-block; }
.sm-wrap .sm-btn.sm-b-lesen   { background: #6dac20 !important; }
.sm-wrap .sm-btn.sm-b-technik { background: #546e7a !important; }
.sm-wrap .sm-btn.sm-b-aktion  { background: #e0620d !important; }
/* Eigene Hover- und Fokusfarben je Gruppe - sonst uebernimmt der Rahmen. */
.sm-wrap .sm-btn.sm-b-lesen:hover,   .sm-wrap .sm-btn.sm-b-lesen:focus   { background: #5c9219 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-technik:hover, .sm-wrap .sm-btn.sm-b-technik:focus { background: #435962 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-aktion:hover,  .sm-wrap .sm-btn.sm-b-aktion:focus  { background: #b84f0a !important; color: #fff !important; }
.sm-punkt.sm-b-lesen   { background: #6dac20; }
.sm-punkt.sm-b-technik { background: #546e7a; }
.sm-punkt.sm-b-aktion  { background: #e0620d; }
/* Reiterinhalte: nur der aktive ist sichtbar.
   Ohne diese zwei Zeilen stehen alle fuenf Reiter untereinander.
   MIT ihnen und OHNE serverseitiges sm-active ist die Seite dagegen
   vollstaendig leer, sobald das Skript nicht laeuft - genau das war bis
   07.08.2026 der Fall. Die Klasse gehoert deshalb schon ins ausgelieferte
   HTML, siehe die Reiterleiste weiter unten. */
.sm-seite { display: none; padding-top: 4px; }
.sm-seite.sm-active { display: block; }
.sm-hinweis { border: 1px solid #cfe3b0; background: #f2f8ea; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-warnung { border: 1px solid #f0c9a0; background: #fdf4ec; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-an  { color: #1a7f1a; font-weight: 700; }
.sm-aus { color: #b00000; font-weight: 700; }
.sm-grau { color: #888; font-weight: 700; }
/* Ab hier und in .sm-pre/.sm-knopfreihe form: Ergaenzungen dieses Plugins,
   nicht aus der Vorlage.
   Eingabefelder: sie tragen data-role="none", jQuery Mobile legt also keinen
   Behaelter um sie, und die Behaelterregeln oben greifen nicht. Ohne diese
   Regel stuenden sie als nackte Browserfelder da. Die Vorlage verbietet sie
   nicht - ihr Satz "ausschliesslich der Behaelter" gilt fuer Felder, die
   jQuery Mobile umbaut (AWM-Abfuhr und ACTiKamera gestalten ebenso). */
.sm-feld input[type=text], .sm-feld input[type=password], .sm-feld input[type=number] {
    width: 100%; max-width: 520px; padding: 8px 10px; border: 1px solid #ccc;
    border-radius: 6px; font-size: 0.95em; box-sizing: border-box; }
.sm-feld input[type=checkbox] { width: 17px; height: 17px; margin: 0 6px 0 0; vertical-align: middle; }
/* X-2: das beanstandete Feld nach der Umleitung (Regeln/04). */
.sm-feld input.sm-beanstandet { border: 2px solid #b00000; background: #fff6f6; }
/* Eine Tabelle, die breiter ist als das Fenster, braucht ihre eigene
   Bildlaufleiste - sonst steht die letzte Spalte ausserhalb und ist
   UNERREICHBAR, nicht bloss unbequem. */
.sm-breit { overflow-x: auto; -webkit-overflow-scrolling: touch; margin: 10px 0; }
.sm-breit .sm-tbl { margin: 0; min-width: 760px; }
/* Ein Auswahlfeld muss man als Auswahlfeld erkennen. Die Raute im SVG wird als
   %23 geschrieben: eine rohe Raute beendet in einer CSS-Adresse den Wert. */
.sm-wrap select {
    appearance: none; -webkit-appearance: none; -moz-appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='9' viewBox='0 0 14 9'%3E%3Cpath d='M1 1l6 6 6-6' fill='none' stroke='%234f7d17' stroke-width='2'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 10px center;
    padding-right: 32px; cursor: pointer; }
.sm-tbl select { padding-right: 28px; background-position: right 7px center; }
/* Ergaenzung (Welle Bild, Entscheidung 45): Bild der Bausteine aus dem gemeinsamen Musterprojekt. */
.sm-bild { margin: 12px 0; }
.sm-bild img { max-width: 100%; height: auto; border: 1px solid #ccc; border-radius: 4px; background: #fff; }
.sm-bild figcaption { font-size: .9em; color: #555; margin-top: 4px; }
/* Welle Bild 11 VOLL (1.2.19): Abschnitte, Schritte und Hinweise je Baustein-Liste. */
.sm-wrap h4.sm-h4 { color: #4f7d17; font-size: 0.98em; font-weight: 700; margin: 22px 0 4px;
    padding-top: 10px; border-top: 1px solid #e0e0e0; }
.sm-schritte { margin: 6px 0 0 18px; padding: 0; }
.sm-schritte li { margin: 3px 0; }
</style>
<div class="sm-wrap">

<?php if (ko_sprache_fehlt()) { ?>
<!-- Bewusst fest im Quelltext und nicht ueber ko_t(): wenn diese Meldung
     noetig ist, kann ko_t() nichts uebersetzen. -->
<div class="sm-warnung">
  <b class="sm-aus">Die Sprachdateien wurden nicht gefunden.</b>
  Deshalb stehen unten nur die Schl&uuml;ssel (ALLG.TITEL, REITER.LOXONE &hellip;)
  statt der Texte. Erwartet werden sie unter
  <span class="sm-mono">&lt;LoxBerry&gt;/templates/plugins/<?= ko_e($ko_p['plugin']) ?>/lang/</span>.
  Meist hilft ein erneutes Installieren des Plugins.
</div>
<?php } ?>

<?php if ($ko_saved) { ?><div class="sm-hinweis"><?= ko_t('MELDUNG.GESPEICHERT') ?></div><?php } ?>
<?php if ($ko_note !== '') { ?><div class="sm-hinweis"><?= $ko_note ?></div><?php } ?>
<?php if ($ko_err !== '') { ?><div class="sm-warnung"><b class="sm-aus"><?= ko_t('MELDUNG.FEHLER') ?></b> <?= $ko_err ?></div><?php } ?>
<?php if ($ko_beanstandungen) { ?>
<div class="sm-warnung"><b><?= ko_t('MELDUNG.BEANSTANDET') ?></b>
<ul style="margin:6px 0 0 18px;">
<?php foreach ($ko_beanstandungen as $ko_b) { ?><li><?= $ko_b ?></li><?php } ?>
</ul>
<?php if (is_array($ko_eingaben)) { ?><div class="sm-hilfe"><?= ko_t('MELDUNG.NICHTS_GESPEICHERT') ?></div><?php } ?>
</div>
<?php } ?>

<div class="sm-kacheln">
  <?php
  /* Die Klasse haengt am ZUSTAND, nicht an "leer oder nicht": "nicht
   * feststellbar" ist grau, nicht rot (Regeln/04). Bis 1.2.6 stand bei
   * schweigendem Helfer ein ROTES Fragezeichen - es sah aus wie ein Fehler
   * des Dienstes. */
  $ko_dl = ko_dienst_lage();
  ?>
  <div class="sm-kachel"><?= ko_e(ko_t('ALLG.DIENST')) ?>
    <b class="<?= !$ko_st ? 'sm-grau' : (!empty($ko_st['kodistarted']) ? 'sm-an' : 'sm-aus') ?>"><?=
      ko_e(ko_dienst_text($ko_st, $ko_dl)) ?></b></div>
  <div class="sm-kachel"><?= ko_e(ko_t('ALLG.AUTOSTART')) ?>
    <b class="<?= !$ko_st ? 'sm-grau' : (!empty($ko_st['kodiautostart']) ? 'sm-an' : 'sm-aus') ?>"><?php
      echo !$ko_st ? '?' : ko_e(!empty($ko_st['kodiautostart']) ? ko_t('ALLG.EIN') : ko_t('ALLG.AUS')); ?></b></div>
  <div class="sm-kachel"><?= ko_e(ko_t('ALLG.SENDER')) ?>
    <b class="<?= ((string) $ko_cfg['sender_ein'] === '1') ? 'sm-an' : 'sm-aus' ?>"><?php
      echo ko_e((string) $ko_cfg['sender_ein'] === '1' ? ko_t('ALLG.EIN') : ko_t('ALLG.AUS')); ?></b></div>
  <div class="sm-kachel">MPEG2 / VC1
    <b><?= ko_e(isset($ko_st['mpeg2status']) ? $ko_st['mpeg2status'] : '?') ?>
       / <?= ko_e(isset($ko_st['vc1status']) ? $ko_st['vc1status'] : '?') ?></b></div>
</div>
<?php if (!$ko_st) { ?>
<div class="sm-warnung"><?= sprintf(ko_t('MELDUNG.STATUS_NICHT_ABRUFBAR'),
    '<span class="sm-mono">sudo ' . ko_e($ko_p['bin']) . '/elevatedhelper.pl action=query</span>') ?></div>
<?php } ?>

<?php
/* Kann Kodi hier ueberhaupt starten? Gemessen am 17.09.2026: ohne
 * Grafiktreiber nicht - und die Seite sagte nur "gestoppt". Die Warnung
 * steht oben, weil sie jede andere Zeile dieser Seite erklaert. */
$ko_bild = ko_bildausgabe();
if ($ko_bild['stand'] === 0) { ?>
<div class="sm-warnung"><?= ko_t('MELDUNG.KEIN_BILD') ?></div>
<?php } ?>

<?php
/* Der Autostart des Gateways - der Wortlaut ist im Haus festgelegt und steht
 * in der Sprachdatei. Ist general.json nicht lesbar ($ko_gw === null),
 * erscheint KEINE Warnung, sondern ein Strich im Reiter Test. Ein fehlender
 * Schluessel Gatewayautostart gilt wie beim Vorbild MG iSmart als "aus". */
if ($ko_gw !== null && !$ko_gw['autostart']) { ?>
<div class="sm-warnung"><b>MQTT:</b> <?= ko_t('MELDUNG.W_AUTOSTART') ?></div>
<?php } ?>
<?php if (!$ko_port) { ?>
<div class="sm-warnung"><?= ko_t('MELDUNG.UDP_WARNUNG') ?></div>
<?php } ?>

<div class="sm-tabs">
	<a class="sm-tab<?= ko_aktiv('tab-settings') ?>" data-ziel="tab-settings"
	   href="index.php?form=settings"><?= ko_e(ko_t('REITER.EINSTELLUNGEN')) ?></a>
	<a class="sm-tab<?= ko_aktiv('tab-schaubild') ?>" data-ziel="tab-schaubild"
	   href="index.php?form=schaubild"><?= ko_e(ko_t('SCHAUBILD.REITER')) ?></a>
	<a class="sm-tab<?= ko_aktiv('tab-mqtt') ?>" data-ziel="tab-mqtt"
	   href="index.php?form=mqtt">MQTT</a>
	<a class="sm-tab<?= ko_aktiv('tab-loxone') ?>" data-ziel="tab-loxone"
	   href="index.php?form=loxone"><?= ko_e(ko_t('REITER.LOXONE')) ?></a>
	<a class="sm-tab<?= ko_aktiv('tab-test') ?>" data-ziel="tab-test"
	   href="index.php?form=test"><?= ko_e(ko_t('REITER.TEST')) ?></a>
	<a class="sm-tab<?= ko_aktiv('tab-log') ?>" data-ziel="tab-log"
	   href="index.php?form=log"><?= ko_e(ko_t('REITER.LOG')) ?></a>
</div>

<!-- ================= Einstellungen ================= -->
<div class="sm-seite<?= ko_aktiv('tab-settings') ?>" id="tab-settings">
<div class="sm-hinweis"><?= ko_t('EINST.WAS_IST_DAS') ?></div>

<!-- Die Legende steht OBEN und nennt genau die Farben dieses Reiters
     (Regeln/04). Bis 1.2.6 stand sie erst unter dem Speichern-Knopf. -->
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= ko_e(ko_t('LEGENDE.LESEN')) ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= ko_e(ko_t('LEGENDE.AKTION')) ?></span>
</div>

<h2><?= ko_e(ko_t('EINST.H_DIENST')) ?></h2>
<div class="sm-hilfe"><?= $ko_st
    ? sprintf(ko_t('EINST.DIENST_ZUSTAND'), '<b>' . ko_e(ko_dienst_text($ko_st, $ko_dl)) . '</b>')
    : ko_e(ko_t('TEST.A_DIENST_UNBEKANNT')) ?></div>
<!-- Start ist gruen, Anhalten und Neustarten orange: die Trennlinie ist
     "kann den Betrieb stoeren" (Regeln/04). Bis 1.2.6 standen alle drei
     orange im Reiter Test. -->
<div class="sm-knopfreihe">
    <form action="index.php" method="post"><?= ko_fmt() ?><input data-role="none" type="hidden" name="activetab" value="tab-settings">
        <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="service" value="start"><?= ko_e(ko_t('TEST.K_START')) ?></button></form>
    <form action="index.php" method="post"><?= ko_fmt() ?><input data-role="none" type="hidden" name="activetab" value="tab-settings">
        <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="service" value="restart"><?= ko_e(ko_t('TEST.K_NEUSTART')) ?></button></form>
    <form action="index.php" method="post"><?= ko_fmt() ?><input data-role="none" type="hidden" name="activetab" value="tab-settings">
        <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="service" value="stop"><?= ko_e(ko_t('TEST.K_STOP')) ?></button></form>
</div>
<?php if ($ko_bild['stand'] === 0) { ?>
<div class="sm-hilfe"><?= ko_t('EINST.START_OHNE_BILD') ?></div>
<?php } ?>

<form action="index.php" method="post">
<?= ko_fmt() ?>
<input data-role="none" type="hidden" name="activetab" value="tab-settings">

<h2>Kodi</h2>
<div class="sm-feld">
    <label for="ko_host"><?= ko_e(ko_t('EINST.L_HOST')) ?></label>
    <input data-role="none" type="text" id="ko_host" name="kodi_host" value="<?= ko_e(ko_feld('settings', 'kodi_host', $ko_cfg['kodi_host'])) ?>"<?= ko_falsch('settings', 'kodi_host') ?>>
    <div class="sm-hilfe"><?= sprintf(ko_t('EINST.H_HOST'), '<span class="sm-mono">127.0.0.1</span>') ?></div>
</div>
<div class="sm-feld">
    <label for="ko_portfeld"><?= ko_e(ko_t('EINST.L_PORT')) ?></label>
    <input data-role="none" type="number" id="ko_portfeld" name="kodi_port" value="<?= ko_e(ko_feld('settings', 'kodi_port', (int) $ko_cfg['kodi_port'])) ?>"<?= ko_falsch('settings', 'kodi_port') ?>>
    <div class="sm-hilfe"><?= ko_t('EINST.H_PORT') ?></div>
</div>
<?php if ($ko_weburl !== '') { ?>
<div class="sm-feld">
    <a data-role="none" class="sm-btn sm-b-lesen" target="_blank" rel="noopener noreferrer"
       href="<?= ko_e($ko_weburl) ?>"><?= ko_e(ko_t('TEST.K_WEBINTERFACE')) ?></a>
    <div class="sm-hilfe"><?= sprintf(ko_t('EINST.H_WEB'),
        '<span class="sm-mono">' . ko_e($ko_weburl) . '</span>') ?></div>
</div>
<?php } ?>
<div class="sm-feld">
    <label for="ko_user"><?= ko_e(ko_t('EINST.L_USER')) ?></label>
    <input data-role="none" type="text" id="ko_user" name="kodi_user" value="<?= ko_e(ko_feld('settings', 'kodi_user', $ko_cfg['kodi_user'])) ?>"<?= ko_falsch('settings', 'kodi_user') ?>>
</div>
<div class="sm-feld">
    <label for="ko_pass"><?= ko_e(ko_t('EINST.L_PASS')) ?></label>
    <!-- Das gespeicherte Passwort steht NICHT im Quelltext der Seite (bis
         1.2.6 stand es dort als value=). Ein leeres Feld laesst es stehen;
         geloescht wird ueber den Haken darunter. -->
    <input data-role="none" type="password" id="ko_pass" name="kodi_pass" value="" autocomplete="new-password"<?= ko_falsch('settings', 'kodi_pass') ?>
        placeholder="<?= ko_e($ko_cfg['kodi_pass'] !== ''
            ? ko_t('EINST.PASS_GESETZT') : ko_t('EINST.PASS_LEER')) ?>">
    <?php if ($ko_cfg['kodi_pass'] !== '') { ?>
    <label><input data-role="none" type="checkbox" name="kodi_pass_loeschen" value="1">
        <?= ko_e(ko_t('EINST.L_PASS_LOESCHEN')) ?></label>
    <?php } ?>
    <div class="sm-hilfe"><?= ko_t('EINST.H_ZUGANG') ?></div>
</div>

<div class="sm-feld">
    <!-- Der versteckte Begleiter kommt IMMER mit. Ein nicht angehaktes
         Kaestchen schickt der Browser gar nicht - ohne ihn liesse sich der
         Haken nie wieder abwaehlen. -->
    <?php /* ... aber nur, wenn der Helfer den Autostart gemeldet hat. Sonst
             stuende das Kaestchen leer da, und ein Speichern wegen eines
             ganz anderen Feldes schaltete den Autostart ab. */ ?>
    <?php if (isset($ko_st['kodiautostart'])) { ?>
    <input data-role="none" type="hidden" name="hat_kodiautostart" value="1">
    <?php } ?>
    <label><input data-role="none" type="checkbox" name="kodiautostart" value="1"
        <?= ko_feld('settings', 'kodiautostart', !empty($ko_st['kodiautostart']) ? '1' : '0') === '1' ? 'checked' : '' ?>>
        <?= ko_e(ko_t('EINST.L_AUTOSTART')) ?></label>
</div>

<h2><?= ko_e(ko_t('EINST.H2_RPC')) ?></h2>
<div class="sm-feld">
    <input data-role="none" type="hidden" name="hat_rpc_ein" value="1">
    <label><input data-role="none" type="checkbox" name="rpc_ein" value="1"
        <?= ko_feld('settings', 'rpc_ein', $ko_cfg['rpc_ein']) === '1' ? 'checked' : '' ?>>
        <?= ko_e(ko_t('EINST.L_RPC')) ?></label>
    <div class="sm-hilfe"><?= ko_t('EINST.H_RPC') ?></div>
</div>

<h2><?= ko_e(ko_t('EINST.H_LIZENZ')) ?></h2>
<div class="sm-hinweis"><?= sprintf(ko_t('EINST.LIZENZ_HINWEIS'),
    '<span class="sm-mono">' . ko_e(isset($ko_st['piserial']) ? $ko_st['piserial'] : '?') . '</span>') ?></div>
<div class="sm-feld">
    <label for="ko_mpeg2">MPEG2 &mdash; <?= ko_e(ko_t('EINST.HINTERLEGT')) ?>
        <span class="sm-mono"><?= ko_e(isset($ko_st['mpeg2lic']) && $ko_st['mpeg2lic'] !== ''
            ? $ko_st['mpeg2lic'] : ko_t('EINST.KEINER')) ?></span></label>
    <input data-role="none" type="text" id="ko_mpeg2" name="licmpeg2" value="" placeholder="0x00000000"<?= ko_falsch('settings', 'licmpeg2') ?>>
</div>
<div class="sm-feld">
    <label for="ko_vc1">VC1 &mdash; <?= ko_e(ko_t('EINST.HINTERLEGT')) ?>
        <span class="sm-mono"><?= ko_e(isset($ko_st['vc1lic']) && $ko_st['vc1lic'] !== ''
            ? $ko_st['vc1lic'] : ko_t('EINST.KEINER')) ?></span></label>
    <input data-role="none" type="text" id="ko_vc1" name="licvc1" value="" placeholder="0x00000000"<?= ko_falsch('settings', 'licvc1') ?>>
</div>

<div class="sm-knopfreihe">
<button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="save" value="1"><?= ko_e(ko_t('ALLG.SPEICHERN')) ?></button>
</div>
</form>

<?= ko_ansage_form_html(ko_fmt() . '<input data-role="none" type="hidden" name="activetab" value="tab-settings">') ?>
<h2><?= ko_e(ko_t('SICH.H_SICHERUNG')) ?></h2>
<div class="sm-warnung"><?= ko_t('SICH.GEHEIM') ?></div>
<div class="sm-hilfe"><?= ko_t('SICH.HINWEIS') ?></div>
<?php
/* Gespeicherte Werte, die das Zurueckspielen abweisen wuerde (Befund U3,
 * 29.09.2026) - hier am Knopf genannt, weil die Sicherung sie nur als Hinweis
 * fuehrt. Das Passwort wird nicht gezeigt. */
$ko_altwerte = ko_cfg_altwerte();
if ($ko_altwerte) {
    $ko_aw = array();
    foreach ($ko_altwerte as $ko_k => $ko_v) {
        $ko_aw[] = '<span class="sm-mono">' . ko_e($ko_k) . ' = '
            . ko_e($ko_k === 'kodi_pass' ? '***' : addcslashes($ko_v, "\0..\37\177")) . '</span>';
    }
    ?>
<div class="sm-warnung"><?= sprintf(ko_t('SICH.ALTWERT'), implode(', ', $ko_aw)) ?></div>
<?php } ?>
<?php
/* X-3 (Verbesserungsbau 01.10.2026): wuerde die EIGENE Sicherung beim
 * Zurueckspielen abgewiesen (etwa wegen eines Addon-Felds des Plugins),
 * steht es hier - mit den Namen, nie den Werten. Dieselbe Pruefung wie beim
 * Zurueckspielen (ko_rueckspiel_befund). */
/* K17 (1.2.22): ko_rueckspiel_befund() liest ueber ko_sicherung_json() die Addon-Einstellungen (sudo, addonread) -
 * nur, wenn dieser Reiter serverseitig offen ist; er ist der Standardreiter. */
$ko_rsb = $ko_tab === 'tab-settings' ? ko_rueckspiel_befund() : array();
if ($ko_rsb) { ?>
<div class="sm-warnung"><?= sprintf(ko_t('SICH.RUECKSPIEL_ABGEWIESEN'), ko_e(implode(', ', $ko_rsb))) ?></div>
<?php } ?>
<!-- ZWEI GETRENNTE FORMULARE. Das Sichern schickt einen Download und ruft exit
     auf; das Zurueckspielen braucht enctype="multipart/form-data". Wer beides
     in ein Formular legt, bekommt entweder keinen Upload oder einen Download,
     der das Speichern verschluckt. -->
<div class="sm-knopfreihe">
<form action="index.php" method="post">
  <?= ko_fmt() ?>
  <input data-role="none" type="hidden" name="activetab" value="tab-settings">
  <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="sichern" value="1"><?= ko_e(ko_t('SICH.K_SICHERN')) ?></button>
</form>
</div>
<form action="index.php" method="post" enctype="multipart/form-data">
  <?= ko_fmt() ?>
  <input data-role="none" type="hidden" name="activetab" value="tab-settings">
  <div class="sm-feld">
    <label for="ko_datei"><?= ko_e(ko_t('SICH.L_DATEI')) ?></label>
    <!-- accept ist ein Hinweis fuer den Dateidialog und KEINE Pruefung - der
         Browser haelt sich nicht immer daran, und ein Upload kommt ohnehin
         auch ohne Browser. Geprueft wird serverseitig. -->
    <input data-role="none" type="file" id="ko_datei" name="sicherung" accept=".json,application/json,.txt,text/plain">
    <div class="sm-hilfe"><?= ko_t('SICH.H_DATEI') ?></div>
  </div>
  <div class="sm-feld">
    <label><input data-role="none" type="checkbox" name="lizenz_auch" value="1">
      <?= ko_e(ko_t('SICH.L_LIZENZ')) ?></label>
    <div class="sm-hilfe"><?= ko_t('SICH.H_LIZENZ') ?></div>
  </div>
  <?= sicherung_haken_zeile(ko_sicherung_beschreibung()) ?>
  <div class="sm-knopfreihe">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="laden" value="1"><?= ko_e(ko_t('SICH.K_LADEN')) ?></button>
  </div>
</form>
</div>

<!-- ================= Schaubild ================= -->
<div class="sm-seite<?= ko_aktiv('tab-schaubild') ?>" id="tab-schaubild">
<h2><?= ko_e(ko_t('SCHAUBILD.REITER')) ?></h2>
<?= schaubild_reiter_html($ko_schau, $ko_schau_felder) ?>
</div>

<!-- ================= MQTT ================= -->
<div class="sm-seite<?= ko_aktiv('tab-mqtt') ?>" id="tab-mqtt">
<div class="sm-legende">
<span><i class="sm-punkt sm-b-aktion"></i> <?= ko_e(ko_t('LEGENDE.AKTION')) ?></span>
</div>
<h2>MQTT</h2>

<?php
/* Zustand des Gateways - hier, im Reiter MQTT (Regeln/04). Bis 1.2.6 stand er
 * nur als Warnung ueber der Reiterleiste und als Zeile im Reiter Test. */
if ($ko_gw === null) { ?>
<div class="sm-hilfe"><?= ko_t('MQTT.GW_UNBEKANNT') ?></div>
<?php } else { ?>
<div class="sm-hilfe"><?= sprintf(ko_t('MQTT.GW_ZUSTAND'),
    $ko_gwf > 0 ? 'V' . (int) $ko_gwf : ko_e(ko_t('TEST.A_GATEWAY_FASSUNG_UNBEKANNT')),
    $ko_port ? (int) $ko_port : ko_e(ko_t('LOX.NICHT_GESETZT')),
    $ko_gw['autostart'] ? ko_e(ko_t('ALLG.EIN')) : ko_e(ko_t('ALLG.AUS'))) ?></div>
<?php } ?>

<form action="index.php" method="post">
<?= ko_fmt() ?>
<input data-role="none" type="hidden" name="mqtt_save" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
<div class="sm-feld">
    <label for="ko_thema"><?= ko_e(ko_t('MQTT.L_THEMA')) ?></label>
    <input data-role="none" type="text" id="ko_thema" name="mqtt_topic" value="<?= ko_e(ko_feld('mqtt', 'mqtt_topic', $ko_cfg['mqtt_topic'])) ?>"<?= ko_falsch('mqtt', 'mqtt_topic') ?>>
    <div class="sm-hilfe"><?= sprintf(ko_t('MQTT.H_THEMA'),
        '<span class="sm-mono">' . ko_e($ko_cfg['mqtt_topic']) . '/dienst</span>') ?></div>
</div>

<h3><?= ko_e(ko_t('EINST.H_SENDER')) ?></h3>
<div class="sm-hinweis"><?= ko_t('EINST.SENDER_TEXT') ?></div>
<div class="sm-feld">
    <input data-role="none" type="hidden" name="hat_sender_ein" value="1">
    <label><input data-role="none" type="checkbox" name="sender_ein" value="1"
        <?= ko_feld('mqtt', 'sender_ein', $ko_cfg['sender_ein']) === '1' ? 'checked' : '' ?>>
        <?= ko_e(ko_t('EINST.L_SENDER')) ?></label>
</div>
<div class="sm-feld">
    <label for="ko_takt"><?= ko_e(ko_t('EINST.L_TAKT')) ?></label>
    <input data-role="none" type="number" id="ko_takt" name="sender_takt" value="<?= ko_e(ko_feld('mqtt', 'sender_takt', (int) $ko_cfg['sender_takt'])) ?>"<?= ko_falsch('mqtt', 'sender_takt') ?>>
    <div class="sm-hilfe"><?= ko_t('EINST.H_TAKT') ?></div>
</div>
<?php /* Gruppe 10 (1.2.22; Entwurf 3.5, E2/E3): die Haken der Befehlsbruecke im Formular des Reiters MQTT, beide ab
   Werk aus. Speichern startet bzw. haelt die Bruecke sofort (ko_bruecke_schalten()); mit "annehmen" verlangt das
   Speichern ein Praefix ohne Punkt (eigener Fund F4). */ ?>
<h3><?= ko_e(ko_t('BEFEHL.H')) ?></h3>
<div class="sm-hinweis"><?= sprintf(ko_t('BEFEHL.TEXT'), '<span class="sm-mono">' . ko_e(ko_praefix($ko_cfg) . '/befehl/#') . '</span>') ?></div>
<div class="sm-feld">
    <input data-role="none" type="hidden" name="hat_befehle_mqtt_ein" value="1">
    <label><input data-role="none" type="checkbox" name="befehle_mqtt_ein" value="1"
        <?= ko_feld('mqtt', 'befehle_mqtt_ein', $ko_cfg['befehle_mqtt_ein']) === '1' ? 'checked' : '' ?>>
        <?= ko_e(ko_t('BEFEHL.L_EIN')) ?></label>
    <div class="sm-hilfe"><?= ko_t('BEFEHL.H_EIN') ?></div>
</div>
<div class="sm-feld">
    <input data-role="none" type="hidden" name="hat_befehle_mqtt_steuern" value="1">
    <label><input data-role="none" type="checkbox" name="befehle_mqtt_steuern" value="1"
        <?= ko_feld('mqtt', 'befehle_mqtt_steuern', $ko_cfg['befehle_mqtt_steuern']) === '1' ? 'checked' : '' ?>>
        <?= ko_e(ko_t('BEFEHL.L_STEUERN')) ?></label>
    <div class="sm-hilfe"><?= ko_t('BEFEHL.H_STEUERN') ?></div>
</div>
<div class="sm-warnung"><?= ko_t('BEFEHL.HEIMNETZ') ?></div>
<div class="sm-knopfreihe">
<button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ko_e(ko_t('ALLG.SPEICHERN')) ?></button>
</div>
</form>

<h2><?= ko_e(ko_t('MQTT.H_ABO')) ?></h2>
<?php if ($ko_gwf >= 2) { ?>
<div class="sm-hinweis"><?= ko_t('LOX.ABO_V2') ?></div>
<?php } elseif ($ko_abo[0] === 1) { ?>
<div class="sm-hinweis"><?= $ko_abo_satz ?></div>
<?php } else { ?>
<div class="sm-step"><?= ko_e(ko_t('MQTT.ABO_KOPIEREN')) ?>
    <span class="sm-mono"><?= ko_e($ko_cfg['mqtt_topic']) ?>/#</span></div>
<div class="sm-warnung"><?= ko_t('LOX.ABO_PFLICHT') ?></div>
<?php if ($ko_abo[0] === 0) { ?><div class="sm-hilfe"><?= $ko_abo_nein ?></div><?php } ?>
<?php if ($ko_gwf === 0) { ?><div class="sm-hilfe"><?= ko_t('LOX.ABO_V2') ?></div><?php } ?>
<?php } ?>

<h2><?= ko_e(ko_t('LOX.H_THEMEN')) ?></h2>
<div class="sm-hilfe"><?= ko_t('LOX.THEMEN_HINWEIS') ?></div>
<?php /* Gruppe 10 (1.2.22, Entwurf 2.4): die Tabelle kommt aus ko_mqtt_namen() - derselben Quelle wie die
       Namenstabelle im Reiter Einbindung und die Pruefzeile im Reiter Test; dazu status/befehle der Bruecke. Bis
       1.2.21 stand hier die Spalte "in der Vorlage" (die Eingangsvorlage ist entfallen, Entscheidung 1). */ ?>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th><?= ko_e(ko_t('LOX.TH_THEMA')) ?></th><th><?= ko_e(ko_t('LOX.TH_NAME')) ?></th><th><?= ko_e(ko_t('LOX.TH_BEDEUTUNG')) ?></th>
    <th><?= ko_e(ko_t('LOX.TH_WERTE')) ?></th><th><?= ko_e(ko_t('LOX.TH_QUELLE')) ?></th>
    <th><?= ko_e(ko_t('LOX.TH_RETAIN')) ?></th><th><?= ko_e(ko_t('LOX.TH_MUSTER')) ?></th></tr>
<?php foreach (ko_mqtt_namen($ko_cfg) as $ko_nz) { ?>
<tr><td class="sm-mono"><?= ko_e($ko_nz['voll']) ?></td><td class="sm-mono"><?= ko_e($ko_nz['name']) ?></td>
    <td><?= ko_t('THEMA.' . $ko_nz['schl']) ?></td>
    <td><?= ko_t('THEMA.' . $ko_nz['wschl']) ?></td>
    <td><?= ko_e(ko_t($ko_nz['quelle'] === 'plugin' ? 'LOX.Q_PLUGIN' : ($ko_nz['quelle'] === 'addon' ? 'LOX.Q_ADDON' : 'LOX.Q_BRUECKE'))) ?></td>
    <td><?= $ko_nz['retained'] ? ko_e(ko_t('ALLG.JA')) : ko_e(ko_t('ALLG.NEIN')) ?></td>
    <td><?= $ko_nz['muster'] ? ko_e(ko_t($ko_nz['v2'] === 'N' ? 'LOX.V2_N' : 'LOX.V2_HAKEN')) : '&ndash;' ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-hilfe"><?= ko_t('LOX.TEXTTHEMEN') ?></div>
<?php if ((string) $ko_cfg['sender_ein'] !== '1') { ?>
<div class="sm-warnung"><?= sprintf(ko_t('LOX.SENDER_AUS'), ko_themen_plugin_zahl($ko_cfg)) ?></div>
<?php } ?>

<h2><?= ko_e(ko_t('ADDON.H')) ?></h2>
<div class="sm-hinweis"><?= ko_t('ADDON.TEXT') ?></div>
<?php
/* K17 (1.2.22): die Addon-Tabelle fragt den Helfer (sudo, Perl als root, Frist 15 s) - nur, wenn dieser Reiter
 * SERVERSEITIG offen ist (Bauart Reiter Test). Bis 1.2.21 lief addonread bei jedem Klick in jedem Reiter. */
if ($ko_tab === 'tab-mqtt') {
$ko_addon = ko_addon_lesen();
$ko_soll  = ko_addon_soll();
?>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th><?= ko_e(ko_t('ADDON.TH_FELD')) ?></th><th><?= ko_e(ko_t('ADDON.TH_IST')) ?></th><th><?= ko_e(ko_t('ADDON.TH_SOLL')) ?></th></tr>
<?php foreach (ko_addon_schluessel() as $ko_k) { ?>
<tr><td class="sm-mono"><?= ko_e($ko_k) ?></td>
    <td><?= $ko_addon === null ? '<span class="sm-aus">?</span>'
            : ko_e(isset($ko_addon[$ko_k]) && $ko_addon[$ko_k] !== '' ? $ko_addon[$ko_k] : '-') ?></td>
    <td><?= isset($ko_soll[$ko_k])
            ? ko_e($ko_soll[$ko_k] !== '' ? $ko_soll[$ko_k] : '?')
            : '<span class="sm-hilfe">' . ko_e(ko_t('ADDON.GEHOERT_ANWENDER')) . '</span>' ?></td></tr>
<?php } ?>
</table>
</div>
<?php if ($ko_addon === null) { ?>
<div class="sm-warnung"><?= ko_t('ADDON.NICHT_LESBAR') ?></div>
<?php } ?>
<?php
/* KODI-b1: weicht das Thema im Addon vom Praefix ab, steht es hier - und der
 * Knopf "Addon-Thema angleichen" erscheint im Formular darunter. Ohne lesbare
 * Addon-Einstellungen oder bei unzulaessigem Praefix gibt es ihn nicht. */
$ko_thema_soll = isset($ko_soll['mqtt_topic']) ? (string) $ko_soll['mqtt_topic'] : '';
$ko_thema_ab = $ko_addon !== null && $ko_thema_soll !== ''
    && ko_wert_pruefen('mqtt_topic', $ko_thema_soll) === $ko_thema_soll
    && (!isset($ko_addon['mqtt_topic']) || (string) $ko_addon['mqtt_topic'] !== $ko_thema_soll);
if ($ko_thema_ab) { ?>
<div class="sm-warnung"><?= sprintf(ko_t('ADDON.THEMA_ABWEICHUNG'),
    '<span class="sm-mono">' . ko_e(isset($ko_addon['mqtt_topic']) && $ko_addon['mqtt_topic'] !== '' ? $ko_addon['mqtt_topic'] : '-') . '</span>',
    '<span class="sm-mono">' . ko_e($ko_thema_soll) . '</span>') ?></div>
<?php } ?>
<form action="index.php" method="post">
<?= ko_fmt() ?>
<input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
<div class="sm-feld">
  <label><input data-role="none" type="checkbox" name="addon_anhalten" value="1">
    <?= ko_e(ko_t('ADDON.L_ANHALTEN')) ?></label>
  <div class="sm-hilfe"><?= ko_t('ADDON.H_ANHALTEN') ?></div>
</div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="addonschreiben" value="1"><?= ko_e(ko_t('ADDON.K_SETZEN')) ?></button>
<?php if ($ko_thema_ab) { ?>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="addonthema" value="1"><?= ko_e(ko_t('ADDON.K_THEMA')) ?></button>
<?php } ?>
</div>
</form>
<?php } else { ?>
<div class="sm-hinweis"><?= sprintf(ko_t('ADDON.NACHLADEN'), 'index.php?form=mqtt') ?></div>
<?php } ?>
</div>

<!-- ================= Einbindung in Loxone ================= -->
<div class="sm-seite<?= ko_aktiv('tab-loxone') ?>" id="tab-loxone">
<!-- Sieben Schritte mit Baustein-Liste (Regeln/04). Bis 1.2.6 hatte dieser
     Reiter drei Schritte, keine Ausfallerkennung, keine Baustein-Liste und
     keine Gegenprobe. Die Themen-Tabelle steht seit 1.2.7 im Reiter MQTT. -->
<div class="sm-legende">
<span><i class="sm-punkt sm-b-technik"></i> <?= ko_e(ko_t('LEGENDE.TECHNIK')) ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= ko_e(ko_t('LEGENDE.AKTION')) ?></span>
</div>

<h2><?= ko_e(ko_t('LOX.H')) ?></h2>
<?php /* Gruppe 10 (1.2.22; Entwurf 2.5, 3.6, 3.7; E1-E9): MQTT ist der Weg des Musterprojekts fuer Werte UND
   Befehle. Schritt 1 die Werte am Gateway (V1: das Abo fuehrt das Plugin selbst in mqtt_subscriptions.cfg nach; V2:
   Hakenliste mit Noncached), Schritt 2 die Namenstabelle (ko_mqtt_namen(); die Eingangsvorlage mit dem
   VirtualInHttp-Kunstgriff ist entfallen, Entscheidung 1), Schritt 3 die 26 Befehle ueber die Befehlsbruecke mit der
   Vorlage "MQTT-Befehle". Der direkte Weg tcp://...:9090 steht zugeklappt darunter - fuer bestehende Anlagen und
   Fremdsysteme, mit dem Haken "Kodis Fernsteuerung aus dem Heimnetz zulassen" (E4, ab Werk an). */
$ko_ln = ko_mqtt_namen($ko_cfg);
$ko_lpr = ko_praefix($ko_cfg);
$ko_bzl = ko_mqtt_befehl_zeilen($ko_cfg);
$ko_bsp = array();
list($ko_bzo) = ko_bb_zuordnung();
if (is_array($ko_bzo)) {
    foreach ($ko_bzo['befehle'] as $ko_bn => $ko_bx) { $ko_bsp[$ko_bn] = isset($ko_bx['sperre_s']) ? (int) $ko_bx['sperre_s'] : 60; }
}
$ko_desc = array('dienst', 'autostart', 'erreichbar', 'zeitstempel', 'herzschlag', 'status/ok', 'status/zaehler', 'status/ts');
?>
<div class="sm-hinweis"><?= ko_t('LOX.S0') ?></div>
<?php if ((string) $ko_cfg['sender_ein'] !== '1') { ?>
<div class="sm-warnung"><?= sprintf(ko_t('LOX.SENDER_AUS'), ko_themen_plugin_zahl($ko_cfg)) ?></div>
<?php } ?>

<h3><?= ko_e(ko_t('LOX.S1')) ?></h3>
<div class="sm-step"><?= sprintf(ko_t('LOX.SCHRITT1'),
    '<b>' . ($ko_port ? ko_e($ko_port) : ko_e(ko_t('LOX.NICHT_GESETZT'))) . '</b>') ?></div>
<div class="sm-step"><?= ko_t('LOX.S1_SENDER') ?></div>
<div class="sm-step"><?= sprintf(ko_t('LOX.SCHRITT2'),
    '<span class="sm-mono">' . ko_e($ko_cfg['mqtt_topic']) . '/</span>') ?></div>
<?php
/* Was hier steht, haengt von der FASSUNG des MQTT-Gateways ab (seit 1.2.7, unveraendert uebernommen): unter V1 legt
 * das Plugin das Abo selbst in seine Abodatei, unter V2 werden die Datenpunkte angehakt. Ist die Fassung nicht
 * lesbar, stehen BEIDE Saetze da. */
if ($ko_gwf >= 2) { ?>
<div class="sm-hinweis"><?= ko_t('LOX.ABO_V2') ?></div>
<div class="sm-step"><?= ko_t('LOX.SCHRITT3_V2') ?></div>
<?php } elseif ($ko_gwf === 1) { ?>
<?php if ($ko_abo[0] === 1) { ?>
<div class="sm-hinweis"><?= $ko_abo_satz ?></div>
<?php } else { ?>
<div class="sm-step"><?= ko_e(ko_t('MQTT.ABO_KOPIEREN')) ?>
    <span class="sm-mono"><?= ko_e($ko_cfg['mqtt_topic']) ?>/#</span></div>
<div class="sm-warnung"><?= ko_t('LOX.ABO_PFLICHT') ?></div>
<?php if ($ko_abo[0] === 0) { ?><div class="sm-hilfe"><?= $ko_abo_nein ?></div><?php } ?>
<?php } ?>
<div class="sm-step"><?= ko_t('LOX.SCHRITT3_V1') ?></div>
<?php } else { ?>
<?php if ($ko_abo[0] === 1) { ?>
<div class="sm-hinweis"><?= $ko_abo_satz ?></div>
<?php } else { ?>
<div class="sm-step"><?= ko_e(ko_t('MQTT.ABO_KOPIEREN')) ?>
    <span class="sm-mono"><?= ko_e($ko_cfg['mqtt_topic']) ?>/#</span></div>
<div class="sm-warnung"><?= ko_t('LOX.ABO_PFLICHT') ?></div>
<?php if ($ko_abo[0] === 0) { ?><div class="sm-hilfe"><?= $ko_abo_nein ?></div><?php } ?>
<?php } ?>
<div class="sm-hilfe"><?= ko_t('LOX.ABO_V2') ?></div>
<div class="sm-step"><?= ko_t('LOX.SCHRITT3_V1') ?></div>
<div class="sm-step"><?= ko_t('LOX.SCHRITT3_V2') ?></div>
<?php } ?>
<div class="sm-step"><?= ko_t('LOX.S1_V2_LISTE') ?>
<div class="sm-breit">
<table class="sm-tbl" id="ko_hakenliste">
<tr><th>#</th><th><?= ko_e(ko_t('LOX.TH_NAME')) ?></th><th><?= ko_e(ko_t('LOX.TH_ART')) ?></th><th><?= ko_e(ko_t('LOX.TH_V2')) ?></th></tr>
<?php foreach (ko_mqtt_hakenliste() as $ko_hi => $ko_hz) { ?>
<tr><td><?= (int) $ko_hi + 1 ?></td><td class="sm-mono"><?= ko_e(ko_vi_name($ko_hz[0], $ko_cfg)) ?></td>
    <td><?= ko_e(ko_t($ko_hz[1] === 'text' ? 'LOX.ART_TEXT' : 'LOX.ART_ZAHL')) ?></td>
    <td><?= ko_e(ko_t($ko_hz[2] === 'N' ? 'LOX.V2_N' : 'LOX.V2_HAKEN')) ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-hilfe"><?= ko_t('LOX.S1_RECONNECT') ?></div>
</div>

<h3><?= ko_e(ko_t('LOX.S2')) ?></h3>
<div class="sm-step"><?= ko_t('LOX.S2_TEXT') ?></div>
<div class="sm-breit">
<table class="sm-tbl" id="ko_namenstabelle">
<tr><th><?= ko_e(ko_t('LOX.TH_THEMA')) ?></th><th><?= ko_e(ko_t('LOX.TH_NAME')) ?></th><th><?= ko_e(ko_t('LOX.TH_DESC')) ?></th>
    <th><?= ko_e(ko_t('LOX.TH_ART')) ?></th><th><?= ko_e(ko_t('LOX.TH_V2')) ?></th><th><?= ko_e(ko_t('LOX.TH_BEDEUTUNG')) ?></th></tr>
<?php foreach ($ko_ln as $ko_nz) { ?>
<tr><td class="sm-mono"><?= ko_e($ko_nz['voll']) ?></td>
    <td><span class="sm-mono"><?= ko_e($ko_nz['name']) ?></span> <button data-role="none" type="button" class="sm-kopie" data-kopie="<?= ko_e($ko_nz['name']) ?>"><?= ko_e(ko_t('LOX.KOPIEREN')) ?></button></td>
    <td><?= in_array($ko_nz['thema'], $ko_desc, true) ? ko_e(ko_t('VIBESCH.' . strtoupper(str_replace('/', '_', $ko_nz['thema'])))) : '&ndash;' ?></td>
    <td><?= ko_e(ko_t($ko_nz['art'] === 'text' ? 'LOX.ART_TEXT' : 'LOX.ART_ZAHL')) ?></td>
    <td><?= $ko_nz['muster'] ? ko_e(ko_t($ko_nz['v2'] === 'N' ? 'LOX.V2_N' : 'LOX.V2_HAKEN')) : '&ndash;' ?></td>
    <td><?= ko_t('THEMA.' . $ko_nz['schl']) ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-hilfe"><?= ko_t('LOX.S2_RECHTE') ?></div>
<div class="sm-hilfe"><?= ko_t('LOX.S2_PRAEFIX') ?></div>
<script>
(function () {
    var k = document.querySelectorAll('#ko_namenstabelle .sm-kopie');
    for (var i = 0; i < k.length; i++) {
        k[i].addEventListener('click', function () {
            var b = this, n = b.getAttribute('data-kopie');
            var fertig = function () { b.textContent = <?= json_encode(ko_t('LOX.KOPIERT')) ?>; };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(n).then(fertig);
            } else {
                var f = document.createElement('textarea');
                f.value = n; document.body.appendChild(f); f.select();
                try { document.execCommand('copy'); fertig(); } catch (e) {}
                document.body.removeChild(f);
            }
        });
    }
})();
</script>

<h3><?= ko_e(ko_t('LOX.S3')) ?></h3>
<div class="sm-step"><?= sprintf(ko_t('LOX.S3_TEXT'), '<span class="sm-mono">' . ko_e($ko_lpr . '/befehl/#') . '</span>') ?></div>
<?php if ((string) $ko_cfg['befehle_mqtt_ein'] !== '1') { ?>
<div class="sm-warnung"><?= ko_t('LOX.S3_HAKEN_AUS') ?></div>
<?php } elseif ((string) $ko_cfg['befehle_mqtt_steuern'] !== '1') { ?>
<div class="sm-hinweis"><?= ko_t('LOX.S3_STEUERN_AUS') ?></div>
<?php } ?>
<?php if (!ko_praefix_befehle_gueltig($ko_lpr)) { ?>
<div class="sm-warnung"><?= sprintf(ko_t('LOX.S3_PRAEFIX'), '<span class="sm-mono">' . ko_e($ko_lpr) . '</span>') ?></div>
<?php } ?>
<div class="sm-breit">
<table class="sm-tbl" id="ko_befehle">
<tr><th><?= ko_e(ko_t('BEFEHL.T_TITEL')) ?></th><th><?= ko_e(ko_t('BEFEHL.T_THEMA')) ?></th><th><?= ko_e(ko_t('BEFEHL.T_EINGREIFEND')) ?></th><th><?= ko_e(ko_t('BEFEHL.T_SPERRE')) ?></th></tr>
<?php foreach ($ko_bzl as $ko_bz) { ?>
<tr><td><?= ko_e($ko_bz['titel']) ?></td><td class="sm-mono"><?= ko_e('publish ' . $ko_bz['thema'] . ' 1') ?></td>
    <td><?= ko_e(ko_t($ko_bz['eingreifend'] ? 'BEFEHL.T_JA_ZWEITER' : 'BEFEHL.T_NEIN')) ?></td>
    <td><?= isset($ko_bsp[$ko_bz['name']]) ? (int) $ko_bsp[$ko_bz['name']] . ' s' : '?' ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-knopfreihe">
<form action="index.php" method="post">
  <?= ko_fmt() ?>
  <input data-role="none" type="hidden" name="vorlage" value="mqtt">
  <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
  <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= ko_e(ko_t('LOX.K_VORLAGE_MQTT')) ?></button>
</form>
</div>
<div class="sm-hilfe"><?= sprintf(ko_t('LOX.S3_VORLAGE'), count($ko_bzl),
    '<span class="sm-mono">' . ko_e('/dev/udp/' . ko_udp_wirt() . '/' . ($ko_port ? (int) $ko_port : 11884)) . '</span>') ?></div>
<div class="sm-hilfe"><?= ko_t('LOX.S3_NICHTS') ?></div>
<div class="sm-warnung"><?= ko_t('BEFEHL.HEIMNETZ') ?></div>
<div class="sm-hilfe"><?= sprintf(ko_t('BEFEHL.QUITTUNG'), '<span class="sm-mono">' . ko_e($ko_lpr . '/befehl/<name>/quittung') . '</span>') ?></div>

<details class="sm-step" id="ko_tcp">
<summary><b><?= ko_e(ko_t('LOX.S4')) ?></b></summary>
<div class="sm-hilfe"><?= ko_t('LOX.S4_MUSTER') ?></div>
<div class="sm-step"><?= ko_t('LOX.STEUERN_TEXT') ?></div>
<div class="sm-step sm-mono">tcp://<?= ko_e(ko_steuer_wirt()) ?>:9090</div>
<div class="sm-hilfe"><?= ko_t('LOX.ADRESSE_PRUEFEN') ?></div>
<div class="sm-knopfreihe">
<form action="index.php" method="post">
  <?= ko_fmt() ?>
  <input data-role="none" type="hidden" name="vorlage" value="vo">
  <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
  <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= ko_e(ko_t('LOX.K_VORLAGE_VO')) ?></button>
</form>
</div>
<div class="sm-hilfe"><?= sprintf(ko_t('LOX.VORLAGE_HINWEIS'), count(ko_vo_befehle())) ?></div>
<form action="index.php" method="post">
<?= ko_fmt() ?>
<input data-role="none" type="hidden" name="netz_save" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-loxone">
<div class="sm-feld">
    <input data-role="none" type="hidden" name="hat_fernsteuerung_netz_ein" value="1">
    <label><input data-role="none" type="checkbox" name="fernsteuerung_netz_ein" value="1"
        <?= (string) $ko_cfg['fernsteuerung_netz_ein'] === '1' ? 'checked' : '' ?>>
        <?= ko_e(ko_t('LOX.L_NETZ')) ?></label>
    <div class="sm-hilfe"><?= ko_t('LOX.H_NETZ') ?></div>
</div>
<div class="sm-knopfreihe">
<button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ko_e(ko_t('ALLG.SPEICHERN')) ?></button>
</div>
</form>
<?php list(, $ko_vo_xml) = ko_vorlage_vo(); preg_match('/<VirtualOut\s[^>]*Title="([^"]*)"/', $ko_vo_xml, $ko_vo_m); ?>
<div class="sm-hilfe"><?= ko_e(sprintf(ko_t('BAUSTEIN.BEF_TITEL'), isset($ko_vo_m[1]) ? html_entity_decode($ko_vo_m[1], ENT_QUOTES | ENT_XML1, 'UTF-8') : '?')) ?></div>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th><?= ko_e(ko_t('BAUSTEIN.BEF_SP_BEFEHL')) ?></th><th><?= ko_e(ko_t('BAUSTEIN.BEF_SP_BEDEUTUNG')) ?></th></tr>
<?php foreach (ko_vo_befehle() as $ko_c) { ?>
<tr><td class="sm-mono"><?= ko_e($ko_c[0]) ?></td><td><?= ko_e(ko_t('VOBEF.' . $ko_c[1])) ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-hilfe"><?= ko_e(ko_t('BAUSTEIN.BEF_UNTERSCHRIFT')) ?></div>
</details>

<h3><?= ko_e(ko_t('LOX.S5')) ?></h3>
<div class="sm-step"><?= sprintf(ko_t('LOX.S5_TEXT'),
    '<span class="sm-mono">' . ko_e(ko_praefix($ko_cfg)) . '/status/zaehler</span>',
    '<span class="sm-mono">' . ko_e(ko_praefix($ko_cfg)) . '/status/ts</span>',
    '<span class="sm-mono">' . ko_e($ko_cfg['mqtt_topic']) . '/status/ok</span>') ?></div>

<h3><?= ko_e(ko_t('LOX.S6')) ?></h3>
<?php
/* Gruppe 10 (1.2.22, Entwurf Abschnitt 9; E11): drei Seiten aus dem LoxBerry-Plugins Musterprojekt, wortgleich zu den
 * neuen Listenabschnitten "Kodi-NG" (28), "Kodi-NG Fernbedienung" (24), "Kodi-NG Wiedergabe" (38). Die Eingaenge sind
 * Virtuelle Eingaenge mit dem Namen, den das MQTT-Gateway vergibt (ko_vi_name(), dieselbe Stelle wie die
 * Namenstabelle); die 26 Befehle haengen am gemeinsamen Ausgang "LoxBerry MQTT-Gateway" und senden
 * "publish <praefix>/befehl/<name> 1" (ko_mqtt_befehl_zeilen(), dieselbe Quelle wie Tabelle und Vorlage in
 * Schritt 3). Bis 1.2.21 kamen Namen und Titel aus den beiden Vorlagen ko_vorlage() (entfallen) und ko_vorlage_vo()
 * (bleibt fuer bestehende Anlagen). Texte aus [BAUSTEIN]; jede Zelle ist fertiges, maskiertes HTML.
 * Zeile: array(Nr, Typ, Name, Parameter, Eingaenge). */
$ko_vn = function ($name) use ($ko_cfg) {
    return '<span class="sm-mono">' . ko_e(ko_vi_name($name, $ko_cfg)) . '</span>';
};
$ko_bs_mono = function ($s) { return '<span class="sm-mono">' . ko_e($s) . '</span>'; };
$ko_bs_t = function ($s) { return ko_t('BAUSTEIN.' . $s); };
$ko_bs_gw = function ($name) use ($ko_cfg) { return ko_vi_name($name, $ko_cfg); };
$ko_bs_thema = array();
foreach (ko_mqtt_befehl_zeilen($ko_cfg) as $ko_bz) { $ko_bs_thema[$ko_bz['schl']] = $ko_bz['thema']; }
$ko_bs_vo = function ($schl) { return (string) ko_t('VOBEF.' . $schl); };
/* Erst vsprintf auf den Sprachtext, dann maskieren: eingesetzte Namen kommen nie roh heraus. */
$ko_bs_k = function ($schluessel, $argumente = array()) {
    $s = (string) ko_t('BAUSTEIN.' . $schluessel);
    return ko_e($argumente ? vsprintf($s, $argumente) : $s);
};
$ko_bs_m = '&mdash;';
$ko_bs_ein = function ($nr) use ($ko_bs_k) { return $ko_bs_k('E_EIN', array($nr)); };
$ko_bs_aus = function ($pin, $nr) use ($ko_bs_k) { return $ko_bs_k('E_AUSGANG', array($pin, $nr)); };
/* Virtueller Eingang (Gateway-Name). */
$ko_bs_vi_z = function ($nr, $thema, $param) use ($ko_bs_k, $ko_bs_gw, $ko_bs_mono, $ko_bs_m) {
    return array($nr, $ko_bs_k('TYP_VI'), $ko_bs_mono($ko_bs_gw($thema)), $ko_bs_k($param), $ko_bs_m);
};
/* Befehl am Ausgang "LoxBerry MQTT-Gateway": Name = Anzeigename [VOBEF], Parameter mit dem Thema. */
$ko_bs_vo_z = function ($nr, $schl, $param, $verb) use ($ko_bs_k, $ko_bs_vo, $ko_bs_mono, $ko_bs_thema) {
    return array($nr, $ko_bs_k('TYP_VO'), $ko_bs_mono($ko_bs_vo($schl)),
                 $ko_bs_k($param, array(isset($ko_bs_thema[$schl]) ? $ko_bs_thema[$schl] : '?')), $verb);
};
/* Virtueller Texteingang: Name = Gateway-Name des Themas. */
$ko_bs_tx_z = function ($nr, $thema, $param) use ($ko_bs_k, $ko_bs_gw, $ko_bs_mono, $ko_bs_m) {
    return array($nr, $ko_bs_k('T_TEXTEIN'), $ko_bs_mono($ko_bs_gw($thema)), $ko_bs_k($param), $ko_bs_m);
};
/* Uebriger Baustein: Typ-Schluessel, Name <S>_NAME, Parameter <S>_PARAM. */
$ko_bs_zl = function ($nr, $typ, $s, $param, $verb) use ($ko_bs_k, $ko_bs_m) {
    return array($nr, $ko_bs_k($typ), $ko_bs_k($s . '_NAME'), $param === '' ? $ko_bs_m : $ko_bs_k($param), $verb);
};
$ko_bs_ausgang = 'LoxBerry MQTT-Gateway';
$ko_bs_seiten = array(
    array('kopf' => 'BL_ZUSTAND', 'seite' => 'Kodi-NG', 'bild' => 'einbindung_loxone.png', 'zeilen' => array(
        $ko_bs_vi_z(1, 'dienst', 'S1_01_PARAM'),
        $ko_bs_vi_z(2, 'status/zaehler', 'S1_02_PARAM'),
        $ko_bs_vi_z(3, 'status/ok', 'S1_03_PARAM'),
        $ko_bs_zl(4, 'T_KONSTANTE', 'S1_04', 'S1_04_PARAM', $ko_bs_m),
        $ko_bs_zl(5, 'T_VALID', 'S1_05', 'S1_05_PARAM', 'V = #2, En = #4'),
        $ko_bs_zl(6, 'T_NICHT', 'S1_06', '', 'I = #3'),
        $ko_bs_zl(7, 'T_ODER', 'S1_07', '', 'I1 = ' . $ko_bs_aus('error', 5) . ', I2 = #6'),
        $ko_bs_zl(8, 'T_EVZ', 'S1_08', 'S1_08_PARAM', $ko_bs_ein(7)),
        $ko_bs_zl(9, 'T_BENACHR', 'S1_09', 'S1_09_PARAM', $ko_bs_ein(8)),
        $ko_bs_zl(10, 'T_FORMEL', 'S1_10', 'S1_10_PARAM', 'I1 = #1, I2 = #8'),
        $ko_bs_zl(11, 'T_STATUS', 'S1_11', 'S1_11_PARAM', 'V1 = #10'),
        $ko_bs_zl(12, 'T_VTASTE', 'S1_12', 'S1_12_PARAM', $ko_bs_m),
        $ko_bs_vo_z(13, 'V_PLAYPAUSE', 'S1_13_PARAM', $ko_bs_ein(12)),
        $ko_bs_vi_z(14, 'autostart', 'S1_14_PARAM'),
        $ko_bs_zl(15, 'T_STATUS', 'S1_15', 'S1_15_PARAM', 'V1 = #14, V2 = #8'),
        $ko_bs_zl(16, 'T_NICHT', 'S1_16', '', 'I = #1'),
        $ko_bs_zl(17, 'T_UND', 'S1_17', 'S1_17_PARAM', 'I1 = #16, I2 = #14'),
        $ko_bs_zl(18, 'T_EVZ', 'S1_18', 'S1_18_PARAM', $ko_bs_ein(17)),
        $ko_bs_zl(19, 'T_BENACHR', 'S1_19', 'S1_19_PARAM', $ko_bs_ein(18)),
        $ko_bs_zl(20, 'T_STATUS', 'S1_20', 'S1_20_PARAM', 'V1 = #2, V2 = #3, V3 = ' . $ko_bs_aus('error', 5)),
        $ko_bs_vi_z(21, 'erreichbar', 'S1_21_PARAM'),
        $ko_bs_zl(22, 'T_VSCHALTER', 'S1_22', 'S1_22_PARAM', $ko_bs_m),
        $ko_bs_zl(23, 'T_NICHT', 'S1_23', '', 'I = #21'),
        $ko_bs_zl(24, 'T_UND', 'S1_24', '', 'I1 = #1, I2 = #23'),
        $ko_bs_zl(25, 'T_UND', 'S1_25', 'S1_25_PARAM', 'I1 = #24, I2 = #22'),
        $ko_bs_zl(26, 'T_EVZ', 'S1_26', 'S1_26_PARAM', $ko_bs_ein(25)),
        $ko_bs_zl(27, 'T_BENACHR', 'S1_27', 'S1_27_PARAM', $ko_bs_ein(26)),
        $ko_bs_zl(28, 'T_STATUS', 'S1_28', 'S1_28_PARAM', 'V1 = #22, V2 = #1, V3 = #21'),
        ),
        'schritte' => array(
            array('S1_SCHRITT1', array()),
            array('S1_SCHRITT2', array(ko_t('EINST.L_SENDER'), ko_t('ADDON.K_SETZEN'), ko_t('ADDON.L_ANHALTEN'))),
            array('S1_SCHRITT3', array(ko_t('BEFEHL.L_EIN'), ko_t('BEFEHL.L_STEUERN'))),
            array('S1_SCHRITT4', array(ko_t('REITER.EINSTELLUNGEN'), ko_t('EINST.L_RPC'), $ko_bs_gw('erreichbar'))),
            array('S1_SCHRITT5', array()),
            array('S1_SCHRITT6', array($ko_bs_gw('dienst'), $ko_bs_gw('status/zaehler'), $ko_bs_gw('status/ok'), $ko_bs_gw('autostart'), $ko_bs_gw('erreichbar'))),
            array('S1_SCHRITT6B', array($ko_bs_ausgang, '/dev/udp/' . ko_udp_wirt() . '/' . ($ko_port ? (int) $ko_port : 11884), ko_t('LOX.K_VORLAGE_MQTT'))),
            array('S1_SCHRITT6C', array($ko_bs_ausgang, $ko_bs_vo('V_PLAYPAUSE'))),
            array('S1_SCHRITT7', array()),
            array('S1_SCHRITT8', array()),
            array('S1_SCHRITT9', array(ko_t('BAUSTEIN.SP_EINGAENGE'))),
            array('S1_SCHRITT10', array($ko_bs_gw('status/zaehler'))),
            array('S1_SCHRITT11', array()),
        ),
        'hinweise' => array(
            array('S1_H1', array()),
            array('S1_H2', array()),
            array('S1_H3', array(ko_t('TEST.K_START'), ko_t('REITER.EINSTELLUNGEN'))),
            array('S1_H4', array($ko_bs_gw('erreichbar'))),
            array('S1_H5', array(ko_praefix($ko_cfg) . '/befehl/#')),
        )),
    array('kopf' => 'BL_FERN', 'seite' => 'Kodi-NG Fernbedienung', 'bild' => 'einbindung_loxone_fernbedienung.png', 'zeilen' => array(
        $ko_bs_zl(1, 'T_VTASTE', 'S2_01', 'S2_01_PARAM', $ko_bs_m),
        $ko_bs_vo_z(2, 'V_UP', 'S2_02_PARAM', $ko_bs_ein(1)),
        $ko_bs_zl(3, 'T_VTASTE', 'S2_03', 'S2_03_PARAM', $ko_bs_m),
        $ko_bs_vo_z(4, 'V_DOWN', 'S2_VO_PARAM', $ko_bs_ein(3)),
        $ko_bs_zl(5, 'T_VTASTE', 'S2_05', 'S2_05_PARAM', $ko_bs_m),
        $ko_bs_vo_z(6, 'V_LEFT', 'S2_VO_PARAM', $ko_bs_ein(5)),
        $ko_bs_zl(7, 'T_VTASTE', 'S2_07', 'S2_07_PARAM', $ko_bs_m),
        $ko_bs_vo_z(8, 'V_RIGHT', 'S2_VO_PARAM', $ko_bs_ein(7)),
        $ko_bs_zl(9, 'T_VTASTE', 'S2_09', 'S2_09_PARAM', $ko_bs_m),
        $ko_bs_vo_z(10, 'V_SELECT', 'S2_VO_PARAM', $ko_bs_ein(9)),
        $ko_bs_zl(11, 'T_VTASTE', 'S2_11', 'S2_11_PARAM', $ko_bs_m),
        $ko_bs_vo_z(12, 'V_BACK', 'S2_VO_PARAM', $ko_bs_ein(11)),
        $ko_bs_zl(13, 'T_VTASTE', 'S2_13', 'S2_13_PARAM', $ko_bs_m),
        $ko_bs_vo_z(14, 'V_HOME', 'S2_VO_PARAM', $ko_bs_ein(13)),
        $ko_bs_zl(15, 'T_VTASTE', 'S2_15', 'S2_15_PARAM', $ko_bs_m),
        $ko_bs_vo_z(16, 'V_CONTEXT', 'S2_VO_PARAM', $ko_bs_ein(15)),
        $ko_bs_zl(17, 'T_VTASTE', 'S2_17', 'S2_17_PARAM', $ko_bs_m),
        $ko_bs_vo_z(18, 'V_INFO', 'S2_VO_PARAM', $ko_bs_ein(17)),
        $ko_bs_zl(19, 'T_VTASTE', 'S2_19', 'S2_19_PARAM', $ko_bs_m),
        $ko_bs_vo_z(20, 'V_OSD', 'S2_VO_PARAM', $ko_bs_ein(19)),
        $ko_bs_zl(21, 'T_VTASTE', 'S2_21', 'S2_21_PARAM', $ko_bs_m),
        $ko_bs_vo_z(22, 'V_PAGEUP', 'S2_VO_PARAM', $ko_bs_ein(21)),
        $ko_bs_zl(23, 'T_VTASTE', 'S2_23', 'S2_23_PARAM', $ko_bs_m),
        $ko_bs_vo_z(24, 'V_PAGEDOWN', 'S2_VO_PARAM', $ko_bs_ein(23)),
        ),
        'schritte' => array(
            array('S2_SCHRITT1', array()),
            array('S2_SCHRITT2', array(implode(', ', array_map($ko_bs_vo, array('V_UP', 'V_DOWN', 'V_LEFT', 'V_RIGHT', 'V_SELECT', 'V_BACK', 'V_HOME', 'V_CONTEXT', 'V_INFO', 'V_OSD', 'V_PAGEUP', 'V_PAGEDOWN'))), $ko_bs_ausgang)),
            array('S2_SCHRITT3', array()),
            array('S2_SCHRITT4', array()),
        ),
        'hinweise' => array(
            array('S2_H1', array()),
            array('S2_H2', array(ko_praefix($ko_cfg) . '/befehl/#')),
        )),
    array('kopf' => 'BL_WIEDERGABE', 'seite' => 'Kodi-NG Wiedergabe', 'bild' => 'einbindung_loxone_wiedergabe.png', 'zeilen' => array(
        $ko_bs_zl(1, 'T_VTASTE', 'S3_01', 'S3_01_PARAM', $ko_bs_m),
        $ko_bs_vo_z(2, 'V_PLAY', 'S3_02_PARAM', $ko_bs_ein(1)),
        $ko_bs_zl(3, 'T_VTASTE', 'S3_03', 'S3_03_PARAM', $ko_bs_m),
        $ko_bs_zl(4, 'T_VTASTE', 'S3_04', 'S3_04_PARAM', $ko_bs_m),
        $ko_bs_zl(5, 'T_ODER', 'S3_05', 'S3_05_PARAM', 'I1 = #3, I2 = #4'),
        $ko_bs_vo_z(6, 'V_PAUSE', 'S3_06_PARAM', $ko_bs_ein(5)),
        $ko_bs_zl(7, 'T_VTASTE', 'S3_07', 'S3_07_PARAM', $ko_bs_m),
        $ko_bs_zl(8, 'T_VSCHALTER', 'S3_08', 'S3_08_PARAM', $ko_bs_m),
        $ko_bs_zl(9, 'T_FLANKE', 'S3_09', 'S3_09_PARAM', $ko_bs_ein(8)),
        $ko_bs_zl(10, 'T_ODER', 'S3_10', 'S3_10_PARAM', 'I1 = #7, I2 = ' . $ko_bs_aus('On', 9)),
        $ko_bs_vo_z(11, 'V_STOP', 'S3_VO_PARAM', $ko_bs_ein(10)),
        $ko_bs_zl(12, 'T_VTASTE', 'S3_12', 'S3_12_PARAM', $ko_bs_m),
        $ko_bs_vo_z(13, 'V_NEXT', 'S3_VO_PARAM', $ko_bs_ein(12)),
        $ko_bs_zl(14, 'T_VTASTE', 'S3_14', 'S3_14_PARAM', $ko_bs_m),
        $ko_bs_vo_z(15, 'V_PREV', 'S3_VO_PARAM', $ko_bs_ein(14)),
        $ko_bs_zl(16, 'T_VTASTE', 'S3_16', 'S3_16_PARAM', $ko_bs_m),
        $ko_bs_vo_z(17, 'V_SEEK_VOR', 'S3_VO_JEDER_PARAM', $ko_bs_ein(16)),
        $ko_bs_zl(18, 'T_VTASTE', 'S3_18', 'S3_18_PARAM', $ko_bs_m),
        $ko_bs_vo_z(19, 'V_SEEK_ZUR', 'S3_VO_JEDER_PARAM', $ko_bs_ein(18)),
        $ko_bs_zl(20, 'T_VTASTE', 'S3_20', 'S3_20_PARAM', $ko_bs_m),
        $ko_bs_vo_z(21, 'V_VOL_AUF', 'S3_VO_JEDER_PARAM', $ko_bs_ein(20)),
        $ko_bs_zl(22, 'T_VTASTE', 'S3_22', 'S3_22_PARAM', $ko_bs_m),
        $ko_bs_vo_z(23, 'V_VOL_AB', 'S3_VO_JEDER_PARAM', $ko_bs_ein(22)),
        $ko_bs_zl(24, 'T_VTASTE', 'S3_24', 'S3_24_PARAM', $ko_bs_m),
        $ko_bs_vo_z(25, 'V_MUTE_UM', 'S3_VO_PARAM', $ko_bs_ein(24)),
        $ko_bs_zl(26, 'T_VTASTE', 'S3_26', 'S3_26_PARAM', $ko_bs_m),
        $ko_bs_vo_z(27, 'V_MUTE_AN', 'S3_VO_PARAM', $ko_bs_ein(26)),
        $ko_bs_zl(28, 'T_VTASTE', 'S3_28', 'S3_28_PARAM', $ko_bs_m),
        $ko_bs_vo_z(29, 'V_MUTE_AUS', 'S3_VO_PARAM', $ko_bs_ein(28)),
        $ko_bs_zl(30, 'T_VTASTE', 'S3_30', 'S3_30_PARAM', $ko_bs_m),
        $ko_bs_vo_z(31, 'V_QUIT', 'S3_31_PARAM', $ko_bs_ein(30)),
        $ko_bs_tx_z(32, 'event', 'S3_32_PARAM'),
        $ko_bs_tx_z(33, 'movie_title', 'S3_33_PARAM'),
        $ko_bs_tx_z(34, 'episode_title', 'S3_34_PARAM'),
        $ko_bs_tx_z(35, 'music_title', 'S3_35_PARAM'),
        $ko_bs_tx_z(36, 'screensaver', 'S3_36_PARAM'),
        $ko_bs_zl(37, 'T_STATUS', 'S3_37', 'S3_37_PARAM', 'V1 = #32, V2 = #33, V3 = #34, V4 = #35, V5 = #36'),
        $ko_bs_zl(38, 'T_FLANKE', 'S3_38', 'S3_38_PARAM', $ko_bs_k('E_EIN_AUSGANG', array('AQ', 37))),
        ),
        'schritte' => array(
            array('S3_SCHRITT1', array()),
            array('S3_SCHRITT2', array($ko_bs_ausgang, $ko_bs_vo('V_PLAYPAUSE'))),
            array('S3_SCHRITT3', array()),
            array('S3_SCHRITT4', array()),
            array('S3_SCHRITT5', array(implode(', ', array_map($ko_bs_gw, array('event', 'movie_title', 'episode_title', 'music_title', 'screensaver'))), ko_praefix($ko_cfg))),
            array('S3_SCHRITT6', array()),
            array('S3_SCHRITT7', array(ko_t('BAUSTEIN.SP_EINGAENGE'))),
            array('S3_SCHRITT8', array()),
        ),
        'hinweise' => array(
            array('S3_H1', array()),
            array('S3_H2', array()),
            array('S3_H3', array(ko_t('REITER.EINSTELLUNGEN'), ko_t('BEFEHL.L_STEUERN'))),
            array('S3_H4', array()),
            array('S3_H5', array(ko_t('ADDON.K_SETZEN'))),
        )),
);
?>
<div class="sm-hilfe"><?= sprintf($ko_bs_t('VORTEXT'), '<i>' . ko_e($ko_bs_ausgang) . '</i>') ?></div>
<?php foreach ($ko_bs_seiten as $ko_bs_s) { ?>
<h4 class="sm-h4"><?= ko_e(ko_t('LOX.' . $ko_bs_s['kopf'])) ?></h4>
<div class="sm-hinweis"><b><?= $ko_bs_k('SCHRITTE_TITEL') ?></b>
<ol class="sm-schritte">
<?php foreach ($ko_bs_s['schritte'] as $ko_bs_x) { ?>
<li><?= $ko_bs_k($ko_bs_x[0], $ko_bs_x[1]) ?></li>
<?php } ?>
</ol></div>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th>#</th><th><?= ko_e(ko_t('BAUSTEIN.SP_BAUSTEIN')) ?></th><th><?= ko_e(ko_t('BAUSTEIN.SP_NAME')) ?></th>
    <th><?= ko_e(ko_t('BAUSTEIN.SP_PARAMETER')) ?></th><th><?= ko_e(ko_t('BAUSTEIN.SP_EINGAENGE')) ?></th></tr>
<?php foreach ($ko_bs_s['zeilen'] as $ko_bs_z) { ?>
<tr><td><?= (int) $ko_bs_z[0] ?></td><td><?= $ko_bs_z[1] ?></td><td><?= $ko_bs_z[2] ?></td>
    <td><?= $ko_bs_z[3] ?></td><td><?= $ko_bs_z[4] ?></td></tr>
<?php } ?>
</table>
</div>
<div class="sm-warnung"><b><?= $ko_bs_k('HINWEISE_TITEL') ?></b>
<ul class="sm-schritte">
<?php foreach ($ko_bs_s['hinweise'] as $ko_bs_x) { ?>
<li><?= $ko_bs_k($ko_bs_x[0], $ko_bs_x[1]) ?></li>
<?php } ?>
</ul></div>
<figure class="sm-bild">
<img src="<?= ko_e($ko_bs_s['bild']) ?>" alt="<?= ko_e(sprintf(ko_t('LOX.BILD_ALT'), $ko_bs_s['seite'])) ?>" loading="lazy">
<figcaption><?= ko_e(sprintf(ko_t('LOX.BILD_UNTERSCHRIFT'), $ko_bs_s['seite'])) ?></figcaption>
</figure>
<div class="sm-hilfe"><?= ko_t('LOX.MUSTERPROJEKT') ?></div>
<?php } ?>

<h3><?= ko_e(ko_t('LOX.S7')) ?></h3>
<div class="sm-step"><?= sprintf(ko_t('LOX.S7_TEXT'),
    '<span class="sm-mono">' . ko_e($ko_cfg['mqtt_topic']) . '/#</span>',
    $ko_vn('status/zaehler')) ?></div>

</div>

<!-- ================= Test ================= -->
<div class="sm-seite<?= ko_aktiv('tab-test') ?>" id="tab-test">

<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= ko_e(ko_t('LEGENDE.LESEN')) ?></span>
<span><i class="sm-punkt sm-b-technik"></i> <?= ko_e(ko_t('LEGENDE.TECHNIK')) ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= ko_e(ko_t('LEGENDE.AKTION')) ?></span>
</div>

<h2><?= ko_e(ko_t('TEST.H_SELBST')) ?></h2>
<?php
/* NUR, WENN DIESER REITER SERVERSEITIG DER OFFENE IST (Regeln/04). Alle
 * Reiter werden bei jedem Seitenaufruf mitgerendert; die Selbstpruefung ruft
 * den Helfer ueber sudo, fragt dpkg und liest die Addon-Einstellungen - bis
 * 1.2.6 bei jedem Klick im Reiter Einstellungen. */
if ($ko_tab === 'tab-test') { ?>
<div class="sm-breit">
<table class="sm-tbl">
<tr><th style="width:2em;">&nbsp;</th><th><?= ko_e(ko_t('TEST.TH_FRAGE')) ?></th><th><?= ko_e(ko_t('TEST.TH_ANTWORT')) ?></th></tr>
<?php foreach (ko_pruefungen($ko_reiter, __DIR__ . '/index.php') as $ko_z) { ?>
<tr><td style="text-align:center;"><?php
    if ($ko_z['stand'] === 1) { echo '<span class="sm-an">&#10004;</span>'; }
    elseif ($ko_z['stand'] === 0) { echo '<span class="sm-aus">&#10008;</span>'; }
    else { echo '<span style="color:#888;">&#9679;</span>'; }
?></td><td><?= $ko_z['frage'] ?></td><td><?= $ko_z['antwort'] ?></td></tr>
<?php } ?>
</table>
</div>
<?php } else { ?>
<div class="sm-hinweis"><?= sprintf(ko_t('TEST.SELBST_NACHLADEN'), 'index.php?form=test') ?></div>
<?php } ?>

<h3><?= ko_e(ko_t('TEST.H3_ANSEHEN')) ?></h3>
<div class="sm-knopfreihe">
    <a data-role="none" class="sm-btn sm-b-lesen" href="index.php?form=test"><?= ko_e(ko_t('TEST.K_STATUS_NEU')) ?></a>
<?php /* DIESELBE Adresse wie im Reiter Einstellungen - ko_kodi_url() sagt sie
       * einmal. Bis 1.2.1 stand die Regel hier ein zweites Mal, ohne
       * rel="noopener" und ohne Pruefung des Ports: bei Port 0 zeigte der
       * Knopf auf http://<wirt>:0. */
if ($ko_weburl !== '') { ?>
    <a data-role="none" class="sm-btn sm-b-lesen" target="_blank" rel="noopener noreferrer"
       href="<?= ko_e($ko_weburl) ?>"><?= ko_e(ko_t('TEST.K_WEBINTERFACE')) ?></a>
<?php } ?>
</div>

<h3><?= ko_e(ko_t('TEST.H3_TECHNIK')) ?></h3>
<div class="sm-knopfreihe">
    <form action="index.php" method="post"><?= ko_fmt() ?><input data-role="none" type="hidden" name="activetab" value="tab-test">
        <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="test" value="rohdaten"><?= ko_e(ko_t('TEST.K_ROHDATEN')) ?></button></form>
    <form action="index.php" method="post"><?= ko_fmt() ?><input data-role="none" type="hidden" name="activetab" value="tab-test">
        <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="test" value="dienstzustand"><?= ko_e(ko_t('TEST.K_DIENSTZUSTAND')) ?></button></form>
    <form action="index.php" method="post"><?= ko_fmt() ?><input data-role="none" type="hidden" name="activetab" value="tab-test">
        <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="test" value="kodiping"><?= ko_e(ko_t('TEST.K_KODIPING')) ?></button></form>
    <form action="index.php" method="post"><?= ko_fmt() ?><input data-role="none" type="hidden" name="activetab" value="tab-test">
        <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="test" value="addonzeigen"><?= ko_e(ko_t('TEST.K_ADDONZEIGEN')) ?></button></form>
    <form action="index.php" method="post"><?= ko_fmt() ?><input data-role="none" type="hidden" name="activetab" value="tab-test">
        <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="test" value="trockenlauf"><?= ko_e(ko_t('TEST.K_TROCKEN')) ?></button></form>
</div>

<h3><?= ko_e(ko_t('TEST.H3_AKTION')) ?></h3>
<!-- Der Satz, dass diese Knoepfe sofort wirken, gehoert UEBER die Reihe
     (Regeln/04). Kodi starten und anhalten steht seit 1.2.7 im Reiter
     Einstellungen, beim Dienstzustand. -->
<div class="sm-step"><?= ko_t('TEST.SCHALTEN_HINWEIS') ?></div>
<div class="sm-knopfreihe">
    <form action="index.php" method="post"><?= ko_fmt() ?><input data-role="none" type="hidden" name="activetab" value="tab-test">
        <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="mqtttest" value="1"><?= ko_e(ko_t('TEST.K_MQTTTEST')) ?></button></form>
    <form action="index.php" method="post"><?= ko_fmt() ?><input data-role="none" type="hidden" name="activetab" value="tab-test">
        <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="test" value="senderjetzt"><?= ko_e(ko_t('TEST.K_SENDERJETZT')) ?></button></form>
</div>

<?php if ($ko_raw !== '') { ?>
<h3><?= ko_e($ko_rawtitel !== '' ? $ko_rawtitel : ko_t('TEST.H_AUSGABE')) ?></h3>
<div class="sm-pre"><?= $ko_raw ?></div>
<?php } ?>

</div>

<!-- ================= Logdateien ================= -->
<div class="sm-seite<?= ko_aktiv('tab-log') ?>" id="tab-log">
<div class="sm-legende">
<span><i class="sm-punkt sm-b-aktion"></i> <?= ko_e(ko_t('LEGENDE.AKTION')) ?></span>
</div>
<h2><?= ko_e(ko_t('REITER.LOG')) ?></h2>
<div class="sm-hilfe"><span class="sm-mono"><?= ko_e($ko_p['log']) ?></span></div>
<!-- log/plugins liegt auf einer Ramdisk (Regeln/04): das muss dastehen. -->
<div class="sm-hilfe"><?= ko_t('LOG.RAMDISK') ?></div>
<?php
$ko_zeilen = ko_log_ende($ko_p['log'], 300);
if ($ko_zeilen) {
    echo '<div class="sm-pre">' . ko_e(implode("\n", $ko_zeilen)) . '</div>';
} else { ?>
<div class="sm-hinweis"><?= ko_e(ko_t('LOG.KEIN_PROTOKOLL')) ?></div>
<?php } ?>
<!-- Orange, nicht rot: Rot ist im Hausstandard nicht vorgesehen - es liest
     sich als Warnung vor einer Gefahr, und ein geleertes Protokoll ist keine.
     Die Farbe sagt nur: dieser Knopf veraendert etwas. -->
<div class="sm-knopfreihe">
<form action="index.php" method="post">
    <?= ko_fmt() ?>
    <input data-role="none" type="hidden" name="clearlog" value="1">
    <input data-role="none" type="hidden" name="activetab" value="tab-log">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ko_e(ko_t('LOG.K_LEEREN')) ?></button>
</form>
</div>
</div>

</div>
<script>
(function () {
	var reiter = document.querySelectorAll('.sm-tab');
	function zeige(id) {
		reiter.forEach(function (r) { r.classList.toggle('sm-active', r.dataset.ziel === id); });
		document.querySelectorAll('.sm-seite').forEach(function (s) { s.classList.toggle('sm-active', s.id === id); });
		document.querySelectorAll('input[name="activetab"]').forEach(function (f) { f.value = id; });
		if (history.replaceState) { history.replaceState(null, '', 'index.php?form=' + id.replace('tab-', '')); }
	}
	reiter.forEach(function (r) {
		// K15/K17 (1.2.22, Bauart Matter2Lox 0.9.42): Test und MQTT rendern ihre Pruefzeilen bzw. die
		// Addon-Tabelle nur, wenn sie serverseitig offen sind - dort folgt der Browser dem href.
		if (r.dataset.ziel === 'tab-test' || r.dataset.ziel === 'tab-mqtt') { return; }
		// Ohne JavaScript folgt der Browser dem href, und der Server liefert
		// den richtigen Reiter. Mit JavaScript geht es schneller ohne
		// Neuladen - deshalb hier den Verweis abfangen.
		r.addEventListener('click', function (e) { e.preventDefault(); zeige(r.dataset.ziel); });
	});
	// Der Server hat sm-active bereits gesetzt; dieser Aufruf richtet nur die
	// versteckten activetab-Felder aus und ist ansonsten wirkungslos.
	zeige(<?= json_encode($ko_tab) ?>);
})();
</script>
<script src="beschriftung.js?v=<?= (int) @filemtime(__DIR__ . '/beschriftung.js') ?>" defer></script>
<?php
if ($ko_frame) { LBWeb::lbfooter(); }
