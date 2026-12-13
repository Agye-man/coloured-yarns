<?php
/**
 * Send rows as a CSV download (opens in Excel, Numbers and Google Sheets) and stop.
 * Used by the report and stock sheet exports.
 */
function send_csv(string $fileName, array $header, array $rows): void
{
    // A text cell starting with = + - @ (or a tab / return) would run as a formula in Excel or Sheets,
    // so those get a leading apostrophe. Numbers are left alone.
    $safe = function ($cell) {
        if (is_int($cell) || is_float($cell) || (is_string($cell) && preg_match('/^\d+(\.\d+)?$/', $cell))) {
            return $cell;
        }
        $cell = (string) $cell;
        return preg_match('/^[=+\-@\t\r]/', $cell) ? "'" . $cell : $cell;
    };

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // so Excel reads accents and the ₵ / – characters correctly
    fputcsv($out, $header);
    foreach ($rows as $row) {
        fputcsv($out, array_map($safe, $row));
    }
    fclose($out);
    exit;
}
