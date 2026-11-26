<?php

namespace App\Support;

class Csv
{
    /**
     * Make a text cell safe for spreadsheets: a cell that starts with = + - @ (or a control character)
     * is run as a formula by Excel and Google Sheets, so it is prefixed with an apostrophe.
     */
    public static function safe(mixed $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && preg_match('/^[=+\-@\t\r]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }
}
