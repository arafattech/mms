<?php

namespace App\Support;

/**
 * Checks the address the boxes are told to call. A box sits in a family's home on its own
 * Wi-Fi, so it can only reach the website if the address works from the internet.
 */
class WebsiteAddress
{
    /**
     * A plain-language problem with the address, or null when it looks usable from a home.
     */
    public static function warning(?string $address = null): ?string
    {
        $address ??= (string) config('smartmms.website_address');
        $host = strtolower((string) parse_url($address, PHP_URL_HOST));
        $scheme = strtolower((string) parse_url($address, PHP_URL_SCHEME));

        if ($host === '' || $host === 'localhost' || str_starts_with($host, '127.') || $host === '[::1]' || $host === '0.0.0.0') {
            return 'The website address points to this computer only. A box in a family\'s home can not reach it. Set WEBSITE_ADDRESS in .env to the public address of this website.';
        }

        $private = filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;

        if ($private || str_ends_with($host, '.local') || str_ends_with($host, '.test') || ! str_contains($host, '.')) {
            return 'The website address only works inside your own network (office or demo Wi-Fi). A box in a family\'s home can not reach it from outside. For real families, put the website on the internet and set WEBSITE_ADDRESS in .env to its public address.';
        }

        if ($scheme !== 'https') {
            return 'The website address does not use https. Medicine times travel between the box and the website, so use an https address for real families.';
        }

        return null;
    }
}
