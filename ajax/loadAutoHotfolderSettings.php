<?php
/**
 * Liefert die Autohotfolder-Einstellungen als JSON für die Skripte auf dem NAS
 *   Erfolg: HTTP 200 {"ok": true,  "settings": {...}}
 *   Fehler: HTTP 500 {"ok": false, "error": "..."}
 */


// Warnungen würden das JSON zerstören
ini_set("display_errors", "0");

ob_start();
require './../settings/config.php';
ob_end_clean();

const SETTINGS_TABLE = "autohotfoldereinstellungen";
const SETTINGS_COLUMNS = array(
    "INPUT_PATH"           => "string",
    "OUTPUT_PATH"          => "string",
    "WORKING_PATH"         => "string",
    "ERROR_PATH"           => "string",
    "WAITING_PATH"         => "string",
    "CAPTURING_PATH"       => "string",
    "BATCHEN_PATH"         => "string",
    "FINISHED_PATH"        => "string",
    "RAW_PATH"             => "string",
    "PRODUCTION_PATH"      => "string",
    "DVD_LOG_PATH"         => "string",
    "NAS_SHARE_NAME"       => "string",
    "REMOTE_FINISHED_PATH" => "string",
    "BURNER_NAME"          => "string",
    "BURNER_PATH"          => "string",
    "DVD_SPACE_FOR_USE"    => "int",
    "DVD_MAX_IMAGES"       => "int",
);

function send_json($status, array $payload) {
    http_response_code($status);
    header("Content-Type: application/json");
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $sql = "SELECT `" . implode("`, `", array_keys(SETTINGS_COLUMNS)) . "` FROM `" . SETTINGS_TABLE . "`";
    $result = mysql_query($sql);
    if ($result === false) {
        throw new Exception("Abfrage fehlgeschlagen: " . mysql_error());
    }
    $rows = array();
    while ($r = mysql_fetch_assoc($result)) {
        $rows[] = $r;
    }
    mysql_free_result($result);

    if (count($rows) !== 1) {
        throw new Exception("Tabelle " . SETTINGS_TABLE . " muss genau eine Zeile enthalten, gefunden: " . count($rows));
    }

    $settings = array();
    foreach (SETTINGS_COLUMNS as $name => $type) {
        $value = trim((string)$rows[0][$name]);
        if ($value === "") {
            throw new Exception("Einstellung $name ist leer oder NULL");
        }
        if ($type === "int") {
            if (!ctype_digit($value)) {
                throw new Exception("Einstellung $name ist keine Ganzzahl: '$value'");
            }
            $value = (int)$value;
        }
        $settings[$name] = $value;
    }

    send_json(200, array("ok" => true, "settings" => $settings));
} catch (Exception $e) {
    send_json(500, array("ok" => false, "error" => $e->getMessage()));
}