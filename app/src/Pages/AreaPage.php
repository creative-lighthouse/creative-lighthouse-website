<?php

namespace App\Pages;

use Override;
use Page;
use SilverStripe\Assets\Image;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\EmailField;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Startseite eines Bereichs (Collective oder Verein).
 *
 * Alle Unterseiten eines Bereichs hängen im SiteTree unter dieser Seite.
 * Das Feld "Theme" steuert Farben, Logo und Menü für den gesamten Teilbaum.
 * Collective und Verein sind eigene Träger – Kontakt- und Impressumsdaten liegen deshalb hier
 * (nicht in den globalen Einstellungen) und werden von Footer und LegalPage verwendet.
 *
 * @property ?string $Theme
 * @property ?string $ShortName
 * @property ?string $PortalText
 * @property ?string $LegalName
 * @property ?string $Street
 * @property ?string $PostalCode
 * @property ?string $City
 * @property ?string $Email
 * @property ?string $Phone
 * @property ?string $Representatives
 * @property ?string $RegisterInfo
 * @property ?string $VatID
 * @property ?string $ContentResponsible
 * @property ?string $FormRecipient
 * @property ?string $InstagramURL
 * @property ?string $LinkedInURL
 * @property ?string $FacebookURL
 * @property ?string $YouTubeURL
 * @property int $PortalImageID
 * @method \SilverStripe\Assets\Image PortalImage()
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class AreaPage extends Page
{
    public const THEMES = [
        'collective' => 'Creative Lighthouse Collective',
        'verein' => 'Creative Lighthouse e.V.',
    ];

    private static $table_name = 'AreaPage';
    private static $singular_name = 'Bereich';
    private static $plural_name = 'Bereiche';
    private static $description = 'Startseite eines Bereichs (Collective oder Verein)';
    private static $cms_icon_class = 'sp-icon-district-page';
    private static $can_be_root = true;

    private static $db = [
        'Theme' => "Enum('collective,verein', 'collective')",
        'ShortName' => 'Varchar(50)',
        'PortalText' => 'Text',
        // Kontakt & Impressum
        'LegalName' => 'Varchar(255)',
        'Street' => 'Varchar(255)',
        'PostalCode' => 'Varchar(10)',
        'City' => 'Varchar(100)',
        'Email' => 'Varchar(255)',
        'Phone' => 'Varchar(50)',
        'Representatives' => 'Text',
        'RegisterInfo' => 'Text',
        'VatID' => 'Varchar(50)',
        'ContentResponsible' => 'Text',
        'FormRecipient' => 'Varchar(255)',
        // Social Media
        'InstagramURL' => 'Varchar(255)',
        'LinkedInURL' => 'Varchar(255)',
        'FacebookURL' => 'Varchar(255)',
        'YouTubeURL' => 'Varchar(255)',
    ];

    public const SOCIALS = [
        'InstagramURL' => 'Instagram',
        'LinkedInURL' => 'LinkedIn',
        'FacebookURL' => 'Facebook',
        'YouTubeURL' => 'YouTube',
    ];

    private static $has_one = [
        'PortalImage' => Image::class,
    ];

    private static $owns = [
        'PortalImage',
    ];

    #[Override]
    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        $fields->addFieldsToTab('Root.Bereich', [
            DropdownField::create('Theme', 'Bereich / Farbwelt', self::THEMES),
            TextField::create('ShortName', 'Kurzname')
                ->setDescription('Wird im Umschalter in der Menüleiste angezeigt, z. B. "Collective" oder "Verein".'),
            TextareaField::create('PortalText', 'Text auf der Landingpage')
                ->setRows(3),
            UploadField::create('PortalImage', 'Bild auf der Landingpage (optional)')
                ->setFolderName('Bereiche'),
        ]);

        $fields->addFieldsToTab('Root.KontaktRechtliches', [
            LiteralField::create('LegalHint', '<p class="alert alert-info">Diese Angaben erscheinen im Impressum auf der Seite „Datenschutz &amp; Impressum“ dieses Bereichs sowie im Footer. Leere Felder werden nicht angezeigt.</p>'),
            HeaderField::create('ImpressumHeader', 'Impressum', 3),
            TextField::create('LegalName', 'Name des Trägers')
                ->setDescription('z. B. „Creative Lighthouse e.V.“ – so, wie er im Impressum stehen soll.'),
            TextField::create('Street', 'Straße und Hausnummer'),
            TextField::create('PostalCode', 'PLZ'),
            TextField::create('City', 'Ort'),
            TextareaField::create('Representatives', 'Vertreten durch')->setRows(2)
                ->setDescription('z. B. die vertretungsberechtigten Vorstandsmitglieder. Eine Person pro Zeile.'),
            TextareaField::create('RegisterInfo', 'Registereintrag')->setRows(2)
                ->setDescription('z. B. Registergericht und Registernummer.'),
            TextField::create('VatID', 'Umsatzsteuer-ID (falls vorhanden)'),
            TextareaField::create('ContentResponsible', 'Inhaltlich verantwortlich')->setRows(2)
                ->setDescription('Name und Anschrift der verantwortlichen Person (§ 18 Abs. 2 MStV), falls erforderlich.'),
            HeaderField::create('ContactHeader', 'Kontakt', 3),
            EmailField::create('Email', 'E-Mail'),
            TextField::create('Phone', 'Telefon'),
            EmailField::create('FormRecipient', 'Empfänger für Formulare')
                ->setDescription('Leer = E-Mail-Adresse von oben.'),
            HeaderField::create('SocialHeader', 'Social Media', 3),
            TextField::create('InstagramURL', 'Instagram (URL)'),
            TextField::create('LinkedInURL', 'LinkedIn (URL)'),
            TextField::create('FacebookURL', 'Facebook (URL)'),
            TextField::create('YouTubeURL', 'YouTube (URL)'),
        ]);
        $fields->fieldByName('Root.KontaktRechtliches')?->setTitle('Kontakt & Rechtliches');

        return $fields;
    }

    /**
     * Die Seite „Datenschutz & Impressum“ dieses Bereichs.
     */
    public function LegalPage(): ?LegalPage
    {
        return LegalPage::get()->filter('ParentID', $this->ID)->first();
    }

    /**
     * Ausgefüllte Social-Media-Links für Templates (Title, URL).
     */
    public function SocialLinks(): ArrayList
    {
        $links = ArrayList::create();
        foreach (self::SOCIALS as $field => $title) {
            if ($this->$field) {
                $links->push(ArrayData::create(['Title' => $title, 'URL' => $this->$field]));
            }
        }
        return $links;
    }

    public function getFormRecipientEmail(): ?string
    {
        return $this->FormRecipient ?: $this->Email;
    }

    /**
     * Mehrzeilige Felder als einzelne Zeilen (für <br>-freie Ausgabe im Template).
     */
    public function Lines(string $field): ArrayList
    {
        $lines = ArrayList::create();
        foreach (preg_split('/\R/', (string) $this->$field) as $line) {
            if (trim($line) !== '') {
                $lines->push(ArrayData::create(['Line' => trim($line)]));
            }
        }
        return $lines;
    }

    public function getSwitchLabel(): string
    {
        return $this->ShortName ?: (string) $this->MenuTitle;
    }
}
