#!/bin/bash
# Kodi - preupgrade (laeuft als Benutzer loxberry)
#
# command <TEMPFOLDER> <NAME> <FOLDER> <VERSION> <BASEFOLDER>

# [upgrade_daten] Argumente des Installers festhalten - unten sichert der gemeinsame Baustein
# [upgrade_daten] upgrade_daten.sh (neben diesem Skript) den ganzen Datenordner.
UPGD_ORDNER="$3"; UPGD_WURZEL="$5"
[ -f "$(dirname "$0")/upgrade_daten.sh" ] || { echo "<FAIL> Der Baustein upgrade_daten.sh fehlt neben $(basename "$0") - das Paket ist unvollstaendig, nichts angefasst."; exit 2; }
# [upgrade_daten] Einstellungen und Dienstmerker festhalten; nach einem abgebrochenen Update zuerst dessen Stand herstellen.
. "$(dirname "$0")/upgrade_daten.sh" && upgrade_daten_anfang "$UPGD_ORDNER" "$UPGD_WURZEL" "$(dirname "$0")"

ARGV1=$1   # Temporaerer Ordner waehrend der Installation
ARGV3=$3   # Installationsordner des Plugins
ARGV5=$5   # Wurzelverzeichnis des LoxBerry
# Rueckfall, falls sudo die Umgebung ausgeraeumt hat (env_reset).
# Das fuenfte Argument ist das Wurzelverzeichnis und traegt immer.
LBHOMEDIR="${LBHOMEDIR:-$5}"

# DIE WURZEL WIRD GEPRUEFT, NICHT GEGLAUBT (fail closed wie uninstall).
#
# Bis 1.2.7 stand hier nur BASE="${ARGV5:-$LBHOMEDIR}". War beides leer,
# wurde BASE leer, die Pruefung unten fand unter "/config/plugins/kodi_ng"
# nichts, meldete "offenbar eine Erstinstallation" - und der Installer
# loeschte danach die Konfiguration, ohne dass es eine Sicherung gab.
#
# Jetzt zaehlt ein Verzeichnis nur als LoxBerry-Wurzel, wenn es
# config/plugins, data/plugins UND config/system/general.json traegt
# (Regeln/06: ohne general.json trifft eine Suche auf einem Pruefrechner das
# Laufwerk). Reihenfolge: fuenftes Argument, LBHOMEDIR, dann aufwaerts vom
# Ablageort dieses Skripts (der Installer ruft es im ausgepackten Paket
# unterhalb von data/system/tmp/uploads auf), hoechstens acht Ebenen.
#
# Findet sich keine, bricht dieses Skript mit Rueckgabewert 2 ab. Am Geraet
# nachgelesen (sbin/plugininstall.pl, LoxBerry 4.0.0.15, Zeilen 845-874): ein
# Wert groesser 1 beendet die Installation ("Installation cannot be
# continued") VOR purge_installation - die alte Fassung samt Konfiguration
# bleibt dann unberuehrt stehen. Ein Update ohne Sicherung waere schlimmer
# als gar keins.
ko_ist_loxberry() {
    [ -n "$1" ] && [ -d "$1/config/plugins" ] && [ -d "$1/data/plugins" ] \
        && [ -f "$1/config/system/general.json" ]
}
ko_wurzel_suchen() {
    v=$(cd "$(dirname "$(readlink -f "$0")")" 2>/dev/null && pwd)
    i=0
    while [ -n "$v" ] && [ "$v" != "/" ] && [ $i -lt 8 ]; do
        if ko_ist_loxberry "$v"; then
            echo "$v"
            return 0
        fi
        v=$(dirname "$v")
        i=$((i + 1))
    done
    return 1
}
BASE=""
for KO_KAND in "$ARGV5" "$LBHOMEDIR"; do
    if ko_ist_loxberry "$KO_KAND"; then
        BASE="$KO_KAND"
        break
    fi
done
if [ -z "$BASE" ]; then
    BASE=$(ko_wurzel_suchen)
fi
if [ -z "$BASE" ]; then
    echo "<FAIL> Das Wurzelverzeichnis des LoxBerry war nicht zu ermitteln (fuenftes"
    echo "<FAIL> Argument: '$ARGV5', LBHOMEDIR: '$LBHOMEDIR', Suche ab dem Ablageort"
    echo "<FAIL> dieses Skripts ohne Treffer). Die Konfiguration von Kodi NG kann"
    echo "<FAIL> deshalb NICHT gesichert werden, und das Update wuerde sie loeschen."
    echo "<FAIL> Das Update wird hier abgebrochen; die bisherige Fassung bleibt"
    echo "<FAIL> unveraendert installiert."
    exit 2
fi
# Der Rueckfall hiess bis 1.1.9 "kodi" - der Ordnername VOR der
# Umbenennung auf kodi_ng. Griff er, sicherte bzw. suchte dieses
# Skript in einem Verzeichnis, das es nicht mehr gibt.
PDIR="${ARGV3:-kodi_ng}"
# K5 (1.2.22, Hausform Matter2Lox 0.9.44): der Ordnername kommt vom Installer aus der eigenen plugin.cfg;
# trotzdem kein Pfadtrenner, kein ".." und nicht "." oder ".." selbst - alle rm -rf haengen ihn an.
# Rueckgabe 2 bricht VOR purge_installation ab; die bisherige Fassung bleibt stehen.
case "$PDIR" in
    ''|.|..|*/*|*..*)
        echo "<FAIL> Unzulaessiger Ordnername '$PDIR' - das Update wird abgebrochen, die bisherige Fassung bleibt."
        exit 2 ;;
esac

# DIE UPGRADE-MARKE (Entscheidung 1 des Hausherrn, 29.09.2026; Befund I1).
#
# data/plugins/<ordner>.upgrade_laeuft sagt postinstall.sh, dass dies eine
# AKTUALISIERUNG ist: nur dann bleiben Zweitschrift und Upgrade-Sicherung zum
# Zurueckspielen liegen; ohne Marke legt postinstall.sh sie als <name>.alt
# beiseite (Neuinstallation). Entschieden wird allein am Vorhandensein, nicht
# am Alter. Sie liegt NEBEN dem Datenordner - purge_installation loescht den
# Ordner selbst -, und postupgrade.sh entfernt sie erst nach dem geprueften
# Zurueckstellen (seit 1.2.22, K1; bis 1.2.21 postinstall.sh ueber einen trap).
#
# Liegt sie schon, BEVOR dieses Skript sie anlegt, hat ein frueherer Versuch
# dieses Updates nach preupgrade.sh abgebrochen - das braucht der Zweig
# "nichts zu sichern" unten. Laesst sie sich nicht anlegen, bricht das Update
# hier ab (vor purge_installation): ohne Marke hielte postinstall.sh es fuer
# eine Neuinstallation und legte die Einstellungen beiseite, statt sie
# zurueckzustellen.
MARKE="$BASE/data/plugins/$PDIR.upgrade_laeuft"
KO_MARKE_VORHER=0
if [ -f "$MARKE" ]; then KO_MARKE_VORHER=1; fi
mkdir -p "$BASE/data/plugins" 2>/dev/null
if { date +%s > "$MARKE"; } 2>/dev/null && [ -s "$MARKE" ]; then
    echo "<OK> Marke fuer die laufende Aktualisierung angelegt ($MARKE)."
else
    echo "<FAIL> Die Marke $MARKE liess sich nicht anlegen."
    echo "<FAIL> Ohne sie hielte postinstall.sh dieses Update fuer eine Neuinstallation"
    echo "<FAIL> und legte die Einstellungen beiseite. Die Aktualisierung wird"
    echo "<FAIL> abgebrochen; die bisherige Fassung bleibt unveraendert installiert."
    exit 2
fi

# Gruppe 10 (1.2.22, Entwurf 3.5): die Befehlsbruecke anhalten (stop beendet Dienst UND mosquitto_sub). Beim
# Umstieg von 1.2.21 oder frueher gibt es sie noch nicht - dann nichts. Die Marke von eben haelt den Waechter in
# cron.01min bis zum Ende von postupgrade.sh ab (befehlsbruecke.sh start prueft dieselbe Marke; K1).
BBSH="$BASE/bin/plugins/$PDIR/befehlsbruecke.sh"
if [ -f "$BBSH" ]; then
    KO_BB=$(timeout 40 bash "$BBSH" stop 2>&1)
    echo "<INFO> Befehlsbruecke: ${KO_BB:-keine Antwort}"
fi

# Geschweifte Klammern statt Rueckstrich.
#
# Bis 1.0.0 stand hier /tmp/$ARGV1\_upgrade. In bash beendet der Rueckstrich
# den Variablennamen, es funktionierte also - aber es ist genau die Sorte
# Schreibweise, die kippt, sobald jemand die Zeile in eine andere Shell
# uebernimmt. ${ARGV1}_upgrade ist eindeutig.
#
# Wichtiger: die Sicherung liegt jetzt NICHT mehr unter /tmp. Das ist auf
# dem LoxBerry eine Ramdisk. Dieses Plugin setzt REBOOT=true - zwischen
# preupgrade und postupgrade kann also planmaessig ein Neustart liegen, und
# danach waere die Ramdisk leer. Bestand hat nur, was auf der Karte liegt.
# Die Sicherung liegt NEBEN dem Ordner, nicht darin. Gemessen an
# sbin/plugininstall.pl (Zweig master, 23.08.2026): der Installer ruft
# &purge_installation nicht nur beim Deinstallieren, sondern auch im
# Upgrade-Zweig (:886), und deren Rumpf loescht ohne jede Bedingung
# (:1629 ff.) config/plugins/<x>/, bin/plugins/<x>/, data/plugins/<x>/,
# templates/plugins/<x>/ und beide webfrontend/-Ordner. Eine Sicherung IN
# data/plugins/<x>/ wird also von genau dem Schritt vernichtet, den sie
# ueberdauern soll. Der Punkt im Namen ist der ganze Unterschied:
# "rm -rf .../<x>/" trifft den Nachbarn "<x>.upgrade_sicherung" nicht.
SICHER="$BASE/data/plugins/$PDIR.upgrade_sicherung"
NEU="$SICHER.neu"

# ERST DIE NEUE SICHERUNG BAUEN, DANN DIE ALTE WEGRAEUMEN.
#
# Bis 1.2.7 stand an dieser Stelle "rm -rf $SICHER", und erst danach kamen
# mkdir und cp. Zwischen dem Loeschen und dem Fuellen lagen ein "cp -a" ueber
# den ganzen Konfigordner und ein "diff -r" darueber. Brach der Lauf in
# diesem Fenster ab - abgebrochener Installer, volle Karte, Stromausfall -
# und stiess der Anwender dasselbe Upgrade danach erneut an, gab es WEDER die
# alte NOCH eine neue Sicherung: der zweite Lauf loeschte die Sicherung des
# ersten und fand danach keine Konfiguration mehr zum Sichern, weil
# purge_installation config/plugins/<ordner>/ schon abgeraeumt hatte.
#
# Gemessen am 18.09.2026 in WSL/Ubuntu
# (Pruefung-KODI-NG-1.2.8/Pruefstaende/messe_kodi_d.sh, Faelle M1.1 und M2.3):
# nach purge_installation lagen 11 Dateien in der Sicherung, nach dem zweiten
# Upgrade-Versuch 0 - 11 von 11 verloren. Derselbe Ablauf mit der Bauart
# unten: 0 von 11 verloren.
#
# Reihenfolge jetzt wie in GardenaSmartSystem 1.2.10 (preupgrade.sh:126 ff.,
# dort am selben Tag mit 0 von 11 gegengemessen): in $SICHER.neu bauen ->
# Rueckgabewert UND Inhalt pruefen -> die alte nach $SICHER.alt schieben ->
# die neue an ihren Platz umbenennen -> die alte wegwerfen. Beide Namen
# liegen in data/plugins, also auf demselben Dateisystem; nur dort ist mv
# ein Umbenennen und kein Kopieren. In keinem Augenblick gibt es keine
# Sicherung.
echo "<INFO> Sichere die Konfiguration nach $SICHER"
rm -rf "$NEU" 2>/dev/null
mkdir -p "$NEU/config" 2>/dev/null
chmod 0700 "$NEU" 2>/dev/null

# Existenz PRUEFEN, bevor kopiert wird: ohne diese Bedingung meldete cp
# "No such file or directory" ins Installationsprotokoll, sobald es noch
# gar keine Konfiguration gab.
#
# K2 (1.2.22): "Konfiguration vorhanden" heisst kodi.json mit Inhalt - nicht "Ordner nicht leer". Seit 1.2.13
# legt der Installer beim Kopieren config/mqtt_subscriptions.cfg in den Ordner; nach einem Abbruch im langen
# apt-Fenster lag NUR sie dort, und der zweite Anlauf ersetzte die richtige Sicherung durch eine ohne kodi.json
# (Pruefbericht Fall C).
if [ -s "$BASE/config/plugins/$PDIR/kodi.json" ]; then
    # Das Ergebnis PRUEFEN: meldete dieses Skript "gesichert", ohne dass
    # etwas gesichert war, loeschte der Installer danach die einzige Kopie.
    # Rueckgabewert 2 bricht die Aktualisierung vor dem Loeschen ab
    # (plugininstall.pl: >1 = Abbruch), die alte Fassung bleibt stehen.
    if cp -a "$BASE/config/plugins/$PDIR/." "$NEU/config/" \
       && diff -r "$BASE/config/plugins/$PDIR" "$NEU/config" >/dev/null 2>&1; then
        # Die neue Sicherung steht und ist geprueft. Jetzt erst die alte.
        rm -rf "$SICHER.alt" 2>/dev/null
        if [ -e "$SICHER" ] || [ -L "$SICHER" ]; then
            mv "$SICHER" "$SICHER.alt" 2>/dev/null
        fi
        if mv "$NEU" "$SICHER" 2>/dev/null; then
            rm -rf "$SICHER.alt" 2>/dev/null
            echo "<OK> Konfiguration gesichert."
        else
            # Das Umbenennen ist der einzige Schritt, der die alte Sicherung
            # anfasst. Scheitert er, kommt sie zurueck.
            if [ -e "$SICHER.alt" ] || [ -L "$SICHER.alt" ]; then
                mv "$SICHER.alt" "$SICHER" 2>/dev/null
            fi
            rm -rf "$NEU" 2>/dev/null
            echo "<FAIL> Die neue Sicherung liess sich nicht an ihren Platz bringen."
            echo "<FAIL> Platz und Rechte unter $BASE/data/plugins pruefen."
            echo "<FAIL> Die Aktualisierung wird abgebrochen, damit die Konfiguration"
            echo "<FAIL> nicht verlorengeht."
            [ "$KO_MARKE_VORHER" = 1 ] || rm -f "$MARKE" 2>/dev/null
            exit 2
        fi
    else
        rm -rf "$NEU" 2>/dev/null
        echo "<FAIL> Die Konfiguration liess sich NICHT nach $SICHER sichern."
        if [ -d "$SICHER" ]; then
            echo "<FAIL> Die bisherige Sicherung unter $SICHER bleibt unangetastet."
        fi
        echo "<FAIL> Die Aktualisierung wird abgebrochen, damit sie nicht verlorengeht."
        [ "$KO_MARKE_VORHER" = 1 ] || rm -f "$MARKE" 2>/dev/null
        exit 2
    fi
else
    # Dieses Skript laeuft nur bei einem Update - "Erstinstallation" war
    # hier nie die richtige Erklaerung.
    #
    # Eine vorhandene Sicherung bleibt NUR liegen, wenn die Marke schon vor
    # diesem Lauf lag (Entscheidung 1, Befund I1, 29.09.2026). Das ist der
    # gemessene Fall von 1.2.8: nach einem abgebrochenen Upgrade ist der
    # Konfigordner weg, die Sicherung des ersten Laufs ist die einzige
    # Abschrift, und die Marke dieses ersten Laufs liegt noch - postinstall.sh
    # kam nie dran. Ohne Marke stammt die Sicherung aus einem frueheren
    # Vorgang (bis 1.2.11 wurde sie dann beim naechsten Update eingespielt,
    # gemessen mit einem Stand von Monaten) und wird weggeraeumt.
    rm -rf "$NEU" 2>/dev/null
    echo "<INFO> Unter $BASE/config/plugins/$PDIR liegt keine kodi.json - es gibt nichts zu sichern."
    if [ -e "$SICHER" ] || [ -L "$SICHER" ]; then
        # K2 (1.2.22): eine Sicherung MIT kodi.json bei fehlender kodi.json entsteht nur durch einen
        # abgebrochenen Lauf (Pruefbericht K2) - sie ist dann die einzige Abschrift und bleibt, auch ohne Marke.
        if [ ! -L "$SICHER" ] && [ -s "$SICHER/config/kodi.json" ]; then
            echo "<INFO> Die Sicherung eines abgebrochenen Laufs bleibt liegen und wird zurueckgestellt ($SICHER)."
        elif [ "$KO_MARKE_VORHER" = "1" ]; then
            echo "<INFO> Die Sicherung unter $SICHER bleibt liegen: ein frueherer Versuch"
            echo "<INFO> dieses Updates hat abgebrochen (seine Marke lag noch), sie ist die"
            echo "<INFO> einzige Abschrift und wird im naechsten Schritt zurueckgestellt."
        else
            rm -rf "$SICHER" 2>/dev/null
            if [ -e "$SICHER" ] || [ -L "$SICHER" ]; then
                echo "<WARNING> Unter $SICHER liegt eine Sicherung aus einem frueheren Vorgang,"
                echo "<WARNING> die sich nicht entfernen liess. postupgrade.sh spielte sie ein -"
                echo "<WARNING> bitte von Hand entfernen."
            else
                echo "<WARNING> Unter $SICHER lag eine Sicherung aus einem frueheren Vorgang"
                echo "<WARNING> (keine Marke eines abgebrochenen Updates). Sie wurde entfernt,"
                echo "<WARNING> damit dieses Update keinen alten Stand einspielt."
            fi
        fi
    fi
fi

# befehle/ ueberlebt das Update bewusst nicht: die Befehlsbruecke legt den Ordner samt Optionsdatei beim
# Start neu an (Regeln/06, Entscheidung des Hausherrn 15.11.2026). Alles andere im Datenordner traegt der
# Baustein unten ueber das Update.
UPGD_OHNE="befehle"
# [upgrade_daten] Gemeinsamer Baustein (Werkzeuge/gemeinsam/upgrade_daten.sh): den ganzen Datenordner
# [upgrade_daten] neben den Ordner sichern; misslingt das, bricht die Aktualisierung mit Rueckgabe 2 ab.
if [ -f "$(dirname "$0")/upgrade_daten.sh" ] && . "$(dirname "$0")/upgrade_daten.sh"; then
    upgrade_daten_sichern "$UPGD_ORDNER" "$UPGD_WURZEL" || exit 2
else
    echo "<FAIL> Der Baustein upgrade_daten.sh fehlt neben $(basename "$0") - die Aktualisierung wird abgebrochen,"
    echo "<FAIL> die bisherige Fassung bleibt installiert."
    exit 2
fi
exit 0
