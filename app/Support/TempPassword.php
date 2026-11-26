<?php

namespace App\Support;

class TempPassword
{
    /**
     * Letters and digits without look-alikes (no 0/O, 1/l/I), so a password read out over the phone is safe.
     */
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function generate(int $length = 10): string
    {
        $password = '';
        $max = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $password .= self::ALPHABET[random_int(0, $max)];
        }

        return $password;
    }
}
