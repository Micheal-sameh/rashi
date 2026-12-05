<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Support\HtmlString;

class HtmlSanitizer
{
    private static ?HTMLPurifier $purifier = null;

    /**
     * Strip scripts, event handlers, and other dangerous markup from
     * admin-authored rich text before it is stored, so content that is later
     * rendered unescaped (e.g. via Blade's `{!! !!}`) cannot execute script
     * in the browser of a different, lower-trust viewer.
     */
    public static function clean(string $html): string
    {
        return static::purifier()->purify($html);
    }

    /**
     * Sanitize and wrap as HtmlString so views can output it with {{ }}.
     */
    public static function render(?string $html): HtmlString
    {
        return new HtmlString(static::clean((string) $html));
    }

    private static function purifier(): HTMLPurifier
    {
        if (static::$purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('HTML.Allowed', 'p,br,b,strong,i,em,u,ul,ol,li,h1,h2,h3,h4,blockquote,a[href],span[style],div');
            $config->set('CSS.AllowedProperties', ['text-align', 'font-weight', 'font-style', 'text-decoration']);
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $config->set('HTML.TargetBlank', true);
            // No on-disk definition cache: avoids depending on a writable
            // storage path existing in every environment this runs in.
            $config->set('Cache.DefinitionImpl', null);

            static::$purifier = new HTMLPurifier($config);
        }

        return static::$purifier;
    }
}
