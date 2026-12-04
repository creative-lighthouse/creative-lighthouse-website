<?php

namespace App\Extensions;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;

/**
 * Einstellungen der Website (CMS → Settings).
 *
 * NoIndex: Solange angehakt (Standard für die Beta), tragen alle Seiten <meta name="robots" content="noindex, nofollow">
 * und den Header X-Robots-Tag – Suchmaschinen nehmen die Seite nicht auf. Zum Start einfach den Haken entfernen.
 * Bewusst KEIN Disallow in robots.txt: Dann würden Suchmaschinen das noindex nie lesen und verlinkte Adressen
 * könnten trotzdem (ohne Inhalt) in den Ergebnissen auftauchen.
 *
 * @property \SilverStripe\SiteConfig\SiteConfig|\App\Extensions\SiteConfigExtension $owner
 * @property bool $NoIndex
 * @extends \Extension<\SilverStripe\SiteConfig\SiteConfig>
 */
class SiteConfigExtension extends Extension
{
    private static $db = [
        // Boolean(1): auch die bestehende Einstellung startet beim Anlegen der Spalte mit „an“
        'NoIndex' => 'Boolean(1)',
    ];

    protected function updateCMSFields(FieldList $fields): void
    {
        $fields->addFieldToTab('Root.Main', CheckboxField::create('NoIndex', 'Vor Suchmaschinen verbergen (Beta)')
            ->setDescription('Solange angehakt, werden die Seiten nicht in Google & Co. aufgenommen. '
                . 'Zum offiziellen Start den Haken entfernen.'));
    }
}
