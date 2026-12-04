<?php

namespace App\Pages;

use Override;
use Page;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use SilverStripe\Forms\LiteralField;

/**
 * „Datenschutz & Impressum“ eines Bereichs – bewusst eine gemeinsame Seite:
 * oben das Impressum (aus den Angaben der Bereichsseite, Tab „Kontakt & Rechtliches“),
 * darunter die Datenschutzerklärung.
 *
 * @property ?string $ImpressumExtra
 * @property ?string $Privacy
 * @property ?string $PrivacyDate
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class LegalPage extends Page
{
    private static $table_name = 'LegalPage';
    private static $singular_name = 'Datenschutz & Impressum';
    private static $plural_name = 'Datenschutz & Impressum';
    private static $description = 'Impressum (aus den Bereichsdaten) und Datenschutzerklärung auf einer Seite';
    private static $cms_icon_class = 'font-icon-p-shield';
    private static $can_be_root = false;
    private static $allowed_children = [];

    private static $db = [
        'ImpressumExtra' => 'HTMLText',
        'Privacy' => 'HTMLText',
        'PrivacyDate' => 'Date',
    ];

    private static $defaults = [
        'ShowInMenus' => false,
        'MenuPosition' => 'footer',
    ];

    #[Override]
    public function getCMSFields()
    {
        $fields = parent::getCMSFields();
        $fields->removeByName(['Content', 'MenuPosition']);

        $area = $this->getArea();
        $hint = $area
            ? 'Die Impressumsangaben (Träger, Anschrift, Vertretung, Register …) werden auf der Bereichsseite „' . htmlspecialchars((string) $area->Title) . '“ im Tab „Kontakt &amp; Rechtliches“ gepflegt.'
            : 'Diese Seite muss unter einer Bereichsseite liegen – von dort kommen die Impressumsangaben.';

        $fields->addFieldsToTab('Root.Main', [
            LiteralField::create('ImpressumHint', '<p class="alert alert-info">' . $hint . '</p>'),
            HTMLEditorField::create('ImpressumExtra', 'Ergänzungen zum Impressum (optional)')
                ->setRows(6)
                ->setDescription('z. B. Haftungshinweise oder Angaben zur Streitbeilegung.'),
            HTMLEditorField::create('Privacy', 'Datenschutzerklärung')->setRows(30),
            DateField::create('PrivacyDate', 'Stand der Datenschutzerklärung'),
        ], 'Metadata');

        return $fields;
    }
}
