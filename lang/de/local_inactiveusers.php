<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Strings.
 *
 * @package    local_inactiveusers
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['actions'] = 'Warnungen und Löschen';
$string['adminsummary'] = 'Zusammenfassung an die Admins';
$string['adminsummary_desc'] = 'Nach jedem Lauf, in dem gewarnt oder gelöscht wurde, bekommen die Website-Administrator:innen eine Mitteilung und E-Mail mit den Zahlen und einem Link zur Verwaltung.';
$string['btn_delete'] = 'Ausgewählte jetzt löschen …';
$string['btn_protect'] = 'Ausgewählte schützen';
$string['btn_unprotect'] = 'Schutz aufheben';
$string['cohort'] = 'Globale Gruppe ausnehmen';
$string['cohort_desc'] = 'Mitglieder dieser globalen Gruppe (Kohorte) werden nie gewarnt oder gelöscht.';
$string['colauth'] = 'Anmeldeart';
$string['colcreated'] = 'Angelegt';
$string['colemail'] = 'E-Mail';
$string['collastaccess'] = 'Letzter Zugriff';
$string['colname'] = 'Name';
$string['colnever'] = 'nie';
$string['colwarned'] = 'Gewarnt';
$string['days'] = 'Löschen nach (Tage inaktiv)';
$string['days_desc'] = 'Mindestens 30. 365 = ein Jahr. Inaktiv seit dem letzten Zugriff, bei nie genutzten Konten seit der Anlage.';
$string['deleteconfirm'] = '{$a} Konten endgültig löschen? Moodle entfernt dabei Einschreibungen, Rollen, Gruppen, Bewertungen und Abgaben dieser Personen. Das lässt sich nicht rückgängig machen. Gelöscht wird im Hintergrund, bei vielen Konten über einige Minuten.';
$string['deleteconfirm_title'] = 'Konten jetzt löschen';
$string['deletenow'] = 'Endgültig löschen';
$string['deletequeued'] = '{$a} Konten werden im Hintergrund gelöscht. Bis dahin stehen sie in der Liste mit „wird gelöscht“.';
$string['enabled'] = 'Warnen und automatisch löschen';
$string['enabled_desc'] = 'Eingeschaltet warnt die geplante Aufgabe jede Nacht die betroffenen Personen per Mitteilung und E-Mail: zuerst nach der ersten Frist, dann nach der zweiten Frist, frühestens 30 Tage nach der ersten Warnung, jeweils mit dem Löschtermin. Gelöscht wird, wenn der angekündigte Termin erreicht ist, frühestens 30 Tage nach der zweiten Warnung; auch Konten, die beim Einschalten schon alt sind, bekommen erst beide Warnungen. Wer sich anmeldet, fängt neu an. Lässt sich eine Warnung nicht verschicken (keine gültige Adresse, E-Mail abgeschaltet, Versand fehlgeschlagen), wird sie nach 7 Tagen erneut versucht, und das Konto wird nicht automatisch gelöscht. Ausgeschaltet wird niemand gewarnt und nichts automatisch gelöscht; auf der Verwaltungsseite kannst du trotzdem löschen und schützen. Nach der Installation aus.';
$string['excl_admins'] = 'Website-Administrator:innen, das Gastkonto und Konten anderer MNet-Server';
$string['excl_auth'] = 'Anmeldearten: {$a}';
$string['excl_capability'] = 'Personen mit der Berechtigung „Vor Löschung schützen“ (local/inactiveusers:protect, voreingestellt Manager:innen): {$a}';
$string['excl_cohort'] = 'Mitglieder der globalen Gruppe „{$a}“';
$string['excl_list'] = 'Konten auf der Schutzliste: {$a}';
$string['excl_suspended'] = 'Gesperrte Konten';
$string['excludeauth'] = 'Anmeldearten ausnehmen';
$string['excludeauth_desc'] = 'Konten mit diesen Anmeldearten werden nie gewarnt oder gelöscht, etwa Dienstkonten (Webservice) und „Kein Login“.';
$string['exclusions'] = 'Ausnahmen';
$string['exclusions_desc'] = 'Website-Administrator:innen und das Gastkonto werden nie gelöscht. Wer die Berechtigung local/inactiveusers:protect auf Systemebene hat (voreingestellt Manager:innen), auch nicht. Einzelne Konten schützt du auf der Verwaltungsseite.';
$string['exclusions_now'] = 'Nie gewarnt oder gelöscht werden:';
$string['failed_now'] = '{$a} Konten ließen sich nicht per E-Mail warnen (keine gültige Adresse, E-Mail abgeschaltet oder Versand fehlgeschlagen). Sie werden nicht automatisch gelöscht: Prüfe sie unten und lösche oder schütze sie selbst.';
$string['inactiveusers:protect'] = 'Vor Löschung als inaktives Konto schützen';
$string['includesuspended'] = 'Gesperrte Konten auch löschen';
$string['includesuspended_desc'] = 'Aus: Gesperrte Konten (etwa für Unterlagen aufbewahrte) bleiben, werden nicht gewarnt und nicht gelöscht.';
$string['intro'] = 'Warnt Konten, die lange nicht genutzt wurden, per Mitteilung und E-Mail und löscht sie nach dem eingestellten Zeitraum. Löschen ist endgültig. <a href="{$a}">Erst die Verwaltungsseite prüfen</a>, dann „Warnen und automatisch löschen“ einschalten.';
$string['listcapped'] = 'Angezeigt werden die ersten {$a}.';
$string['manage'] = 'Inaktive Konten verwalten';
$string['maxperrun'] = 'Höchstens pro Nacht löschen';
$string['maxperrun_desc'] = 'Obergrenze der Löschungen pro Lauf, schützt vor Fehlern in den Einstellungen. Der Rest folgt in den nächsten Nächten. Auch das Löschen ausgewählter Konten auf der Verwaltungsseite läuft in Paketen zu 50.';
$string['maxwarnings'] = 'Höchstens pro Nacht warnen';
$string['maxwarnings_desc'] = 'Viele Mailserver nehmen in kurzer Zeit nur eine begrenzte Zahl von E-Mails an. Mit 50 bleibt der nächtliche Lauf deutlich darunter; der Rest folgt in den nächsten Nächten. Höchstens 500.';
$string['messageprovider:summary'] = 'Zusammenfassung zu inaktiven Konten (für Admins)';
$string['messageprovider:warning'] = 'Warnung vor dem Löschen des eigenen Kontos';
$string['nocohort'] = 'keine';
$string['noneselected'] = 'Keine Konten ausgewählt.';
$string['pending'] = 'wird gelöscht';
$string['periods'] = 'Zeiträume';
$string['pluginname'] = 'Inaktive Konten';
$string['previewmore'] = '… und {$a} weitere.';
$string['privacy:metadata:core_message'] = 'Warnungen an die Konten und Zusammenfassungen an die Admins werden als Moodle-Mitteilungen (und E-Mail) verschickt.';
$string['privacy:metadata:notice'] = 'Verschickte Warnungen vor dem Löschen eines inaktiven Kontos.';
$string['privacy:metadata:notice:stage'] = 'Erste oder zweite Warnung.';
$string['privacy:metadata:notice:status'] = 'Ob die Warnung verschickt wurde oder nicht verschickt werden konnte.';
$string['privacy:metadata:notice:timedelete'] = 'In der Warnung genannter Löschtermin.';
$string['privacy:metadata:notice:timesent'] = 'Zeitpunkt der Warnung.';
$string['privacy:metadata:notice:userid'] = 'Gewarntes Konto.';
$string['privacy:metadata:protect'] = 'Konten, die eine Admin vor dem Löschen geschützt hat.';
$string['privacy:metadata:protect:timecreated'] = 'Zeitpunkt des Schutzes.';
$string['privacy:metadata:protect:userid'] = 'Geschütztes Konto.';
$string['privacy:metadata:protect:usermodified'] = 'Admin, die das Konto geschützt hat.';
$string['protected_done'] = '{$a} Konten geschützt.';
$string['protectempty'] = 'Keine Konten auf der Schutzliste.';
$string['protectlist'] = 'Schutzliste';
$string['selectall'] = 'Alle auswählen';
$string['settings'] = 'Einstellungen';
$string['stage1'] = 'Länger als {$a} Tage inaktiv (erste Warnung)';
$string['stage2'] = 'Länger als {$a} Tage inaktiv (zweite Warnung)';
$string['stage3'] = 'Länger als {$a} Tage inaktiv (wird gelöscht)';
$string['stageempty'] = 'Keine Konten.';
$string['status_off'] = 'Warnen und automatisch löschen ist AUS: Niemand wird gewarnt, nichts wird automatisch gelöscht. Konten löschst oder schützt du hier selbst, oder du schaltest es in den Einstellungen ein.';
$string['status_on'] = 'Warnen und automatisch löschen ist AN: Jede Nacht werden bis zu {$a->max} Konten gelöscht, die länger als {$a->days} Tage inaktiv sind, beide Warnungen bekommen haben und deren angekündigter Termin erreicht ist (frühestens {$a->grace} Tage nach der zweiten Warnung).';
$string['summary_body'] = 'Inaktive Konten auf {$a->site}, letzter Lauf:

Erste Warnungen verschickt: {$a->first}
Zweite Warnungen verschickt: {$a->second}
Warnungen nicht verschickt: {$a->failed}
Konten gelöscht: {$a->deleted}

Verwalten, schützen oder sofort löschen: {$a->url}';
$string['summary_subject'] = '{$a->site}: inaktive Konten – {$a->first} + {$a->second} gewarnt, {$a->deleted} gelöscht';
$string['taskcleanup'] = 'Inaktive Konten warnen und löschen';
$string['unprotected_done'] = 'Schutz bei {$a} Konten aufgehoben.';
$string['warn_on'] = 'Gewarnt wird nach {$a->first} und nach {$a->second} Tagen Inaktivität (die zweite Warnung frühestens 30 Tage nach der ersten), je mit Mitteilung und E-Mail an die Person, höchstens {$a->max} pro Nacht.';
$string['warnedon'] = 'am {$a->sent}, Löschung ab {$a->delete}';
$string['warnfailedon'] = 'E-Mail am {$a->sent} fehlgeschlagen – wird nicht automatisch gelöscht';
$string['warnfirst'] = 'Erste Warnung nach (Tage inaktiv)';
$string['warnfirst_desc'] = '182 = etwa sechs Monate.';
$string['warning_body'] = 'Hallo {$a->name},

dein Konto auf {$a->site} wurde lange nicht genutzt. Aus Datenschutzgründen werden ungenutzte Konten gelöscht. Dein Konto wird ab dem {$a->date} gelöscht, mit deinen Kurseinschreibungen, Abgaben und Bewertungen.

Willst du es behalten, melde dich einfach vorher einmal an: {$a->url}

Diese Nachricht wurde automatisch verschickt.';
$string['warning_body_last'] = 'Hallo {$a->name},

letzte Erinnerung: Dein Konto auf {$a->site} wurde lange nicht genutzt und wird ab dem {$a->date} gelöscht, mit deinen Kurseinschreibungen, Abgaben und Bewertungen.

Willst du es behalten, melde dich einfach vorher einmal an: {$a->url}

Diese Nachricht wurde automatisch verschickt.';
$string['warning_login'] = 'Jetzt anmelden';
$string['warning_subject'] = '{$a->site}: Dein Konto wird ab dem {$a->date} gelöscht';
$string['warningfailed'] = 'Die Warnung konnte nicht verschickt werden.';
$string['warnsecond'] = 'Zweite Warnung nach (Tage inaktiv)';
$string['warnsecond_desc'] = '273 = etwa neun Monate. Liegt immer vor dem Löschen; die zweite Warnung kommt frühestens 30 Tage nach der ersten, gelöscht wird frühestens 30 Tage nach der zweiten.';
