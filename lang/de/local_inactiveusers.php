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

$string['colauth'] = 'Anmeldeart';
$string['colcreated'] = 'Angelegt';
$string['colemail'] = 'E-Mail';
$string['collastaccess'] = 'Letzter Zugriff';
$string['colname'] = 'Name';
$string['colnever'] = 'nie';
$string['days'] = 'Inaktiv seit (Tage)';
$string['days_desc'] = 'Mindestens 30. 365 = ein Jahr.';
$string['enabled'] = 'Automatisch löschen';
$string['enabled_desc'] = 'Eingeschaltet löscht die geplante Aufgabe jede Nacht inaktive Konten. Nach der Installation aus.';
$string['intro'] = 'Löscht Konten, die im eingestellten Zeitraum nicht genutzt wurden: letzter Zugriff und Anlage liegen beide länger zurück. Website-Administratoren und das Gastkonto werden nie gelöscht. Löschen ist endgültig. <a href="{$a}">Erst die Vorschau prüfen</a>, dann einschalten.';
$string['maxperrun'] = 'Höchstens pro Nacht';
$string['maxperrun_desc'] = 'Obergrenze der Löschungen pro Lauf, schützt vor Fehlern in den Einstellungen. Der Rest folgt in den nächsten Nächten.';
$string['pluginname'] = 'Inaktive Konten';
$string['preview'] = 'Vorschau: Konten, die gelöscht werden';
$string['previewcount'] = 'Inaktive Konten: {$a}';
$string['previewmore'] = '… und {$a} weitere.';
$string['privacy:metadata'] = 'Das Plugin speichert keine personenbezogenen Daten. Es löscht inaktive Konten über Moodle selbst.';
$string['settings'] = 'Einstellungen';
$string['status_off'] = 'Automatisches Löschen ist AUS. Inaktiv seit mehr als {$a->days} Tagen; gelöscht wird erst, wenn du es einschaltest.';
$string['status_on'] = 'Automatisches Löschen ist AN: Jede Nacht werden bis zu {$a->max} Konten gelöscht, die länger als {$a->days} Tage inaktiv sind.';
$string['taskcleanup'] = 'Inaktive Konten löschen';
