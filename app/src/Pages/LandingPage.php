<?php

namespace App\Pages;

use Override;
use Page;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Model\List\SS_List;

/**
 * Neutrale Einstiegsseite, auf der man Collective oder Verein auswählt.
 *
 * Unter den Portalen können beliebige Blöcke folgen (z. B. FAQ).
 *
 * @property ?string $Kicker
 * @property ?string $Headline
 * @property ?string $Intro
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class LandingPage extends Page
{
    private static $table_name = 'LandingPage';
    private static $singular_name = 'Landingpage';
    private static $plural_name = 'Landingpages';
    private static $description = 'Einstiegsseite mit Auswahl zwischen den Bereichen';
    private static $cms_icon_class = 'sp-icon-intro-page';
    private static $can_be_root = true;
    private static $allowed_children = 'none';

    private static $db = [
        'Kicker' => 'Varchar(100)',
        'Headline' => 'Varchar(255)',
        'Intro' => 'Text',
    ];

    #[Override]
    public function getCMSFields()
    {
        $fields = parent::getCMSFields();
        $fields->removeByName(['Content', 'MenuPosition']);

        $fields->addFieldsToTab('Root.Main', [
            TextField::create('Kicker', 'Dachzeile'),
            TextField::create('Headline', 'Überschrift')
                ->setDescription('Ein "|" erzeugt einen Zeilenumbruch.'),
            TextareaField::create('Intro', 'Einleitung')->setRows(3),
        ], 'ElementalArea');

        return $fields;
    }

    /**
     * Alle veröffentlichten Bereiche in der Reihenfolge des SiteTrees.
     */
    public function Areas(): SS_List
    {
        return AreaPage::get()->filter('ParentID', 0)->sort('Sort');
    }

    /**
     * Überschrift mit Zeilenumbrüchen (| → <br>), HTML-escaped.
     */
    public function getHeadlineHTML(): string
    {
        $lines = array_map(
            fn(string $line) => htmlspecialchars(trim($line), ENT_QUOTES),
            explode('|', (string) $this->Headline)
        );
        return implode('<br>', $lines);
    }
}
