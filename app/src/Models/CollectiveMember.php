<?php

namespace App\Models;

use Override;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\ListboxField;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;
use SilverStripe\Versioned\Versioned;

/**
 * Mitglied des Creative Lighthouse Collective – eine Firma oder ein Label wie
 * „Music and Light Ahrensburg“ oder „MuchowMedia“. Wird an Portfolio-Einträgen ausgewählt
 * und dort mit Logo als „Umgesetzt von“ gezeigt.
 *
 * @property int $Version
 * @property ?string $Title
 * @property ?string $URL
 * @property ?string $Description
 * @property int $Sort
 * @property int $LogoID
 * @property int $LogoWhiteID
 * @method \SilverStripe\Assets\Image Logo()
 * @method \SilverStripe\Assets\Image LogoWhite()
 * @method \SilverStripe\ORM\ManyManyList|\App\Models\Project[] Projects()
 * @method \SilverStripe\ORM\ManyManyList|\App\Models\TeamMember[] TeamMembers()
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\Versioned
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class CollectiveMember extends DataObject
{
    private static $table_name = 'CollectiveMember';
    private static $singular_name = 'Mitglied des Kollektivs';
    private static $plural_name = 'Mitglieder des Kollektivs';
    private static $default_sort = 'Sort ASC, Title ASC';

    private static $extensions = [
        Versioned::class,
    ];

    private static $db = [
        'Title' => 'Varchar(150)',
        'URL' => 'Varchar(255)',
        'Description' => 'Text',
        'Sort' => 'Int',
    ];

    private static $has_one = [
        'Logo' => Image::class,
        'LogoWhite' => Image::class,
    ];

    private static $belongs_many_many = [
        'Projects' => Project::class,
        'TeamMembers' => TeamMember::class,
    ];

    private static $owns = [
        'Logo',
        'LogoWhite',
    ];

    private static $summary_fields = [
        'Logo.CMSThumbnail' => 'Logo',
        'Title' => 'Name',
        'URL' => 'Website',
        'Projects.Count' => 'Einträge',
    ];

    #[Override]
    public function getCMSFields()
    {
        $fields = parent::getCMSFields();
        $fields->removeByName(['Sort', 'Projects', 'Logo', 'LogoWhite', 'TeamMembers']);
        $fields->dataFieldByName('Title')?->setTitle('Name');
        $fields->dataFieldByName('URL')?->setTitle('Website')->setAttribute('placeholder', 'https://…');
        $fields->dataFieldByName('Description')?->setTitle('Kurzbeschreibung (optional)')->setRows(3);
        $fields->insertAfter('Title', UploadField::create('Logo', 'Logo')
            ->setFolderName('Kollektiv')
            ->setAllowedFileCategories('image/supported')
            ->setDescription('Am besten ein Logo mit transparentem Hintergrund (PNG oder WebP), mind. 400 px breit.'));
        $fields->insertAfter('Logo', UploadField::create('LogoWhite', 'Logo in Weiß (für Bilder)')
            ->setFolderName('Kollektiv')
            ->setAllowedExtensions(['png', 'webp'])
            ->setDescription('Erscheint unten rechts auf den Vorschaubildern der Projekte. Weiß auf transparentem Hintergrund. '
                . 'Ohne eigene Datei wird das normale Logo komplett weiß eingefärbt – bei Logos mit dunkler Fläche '
                . '(z. B. Schrift auf einem schwarzen Kreis) wird daraus allerdings eine weiße Fläche.'));
        $fields->addFieldToTab('Root.Main', ListboxField::create(
            'TeamMembers',
            'Teammitglieder',
            TeamMember::get()->filter('InCollective', true)->map('ID', 'Title')
        )->setDescription('Personen, die zu dieser Firma gehören (nur intern). Lässt sich auch beim Teammitglied auswählen.'));
        return $fields;
    }

    /** Kurzname für Filter und Adresse (?mitglied=music-and-light-ahrensburg) */
    public function getSlug(): string
    {
        return Project::slugify((string) $this->Title) ?: 'mitglied-' . $this->ID;
    }

    /** Logo für dunkle Bilder: eigene weiße Fassung, sonst das normale Logo (wird per CSS weiß gefärbt) */
    public function getImageLogo(): ?Image
    {
        if ($this->LogoWhite()->exists()) {
            return $this->LogoWhite();
        }
        return $this->Logo()->exists() ? $this->Logo() : null;
    }

    /**
     * Anzeigebreite des Logos auf Bildern (px): Alle Logos bekommen dieselbe Fläche,
     * damit breite Schriftzüge nicht größer wirken als runde oder quadratische Logos.
     */
    public function getImageLogoWidth(): int
    {
        $logo = $this->getImageLogo();
        if (!$logo || !$logo->getHeight()) {
            return 0;
        }
        $ratio = $logo->getWidth() / $logo->getHeight();
        $area = 34 * 34;
        return (int) round(min(sqrt($area * $ratio), 72));
    }

    public function getImageLogoIsWhite(): bool
    {
        return $this->LogoWhite()->exists();
    }

    #[Override]
    public function validate(): ValidationResult
    {
        $result = parent::validate();
        if (!trim((string) $this->Title)) {
            $result->addFieldError('Title', 'Bitte einen Namen angeben.');
        }
        return $result;
    }

    public function canView($member = null)
    {
        return true;
    }

    public function canEdit($member = null)
    {
        return Permission::check('CMS_ACCESS_CMSMain', 'any', $member);
    }

    public function canDelete($member = null)
    {
        return $this->canEdit($member);
    }

    public function canCreate($member = null, $context = [])
    {
        return $this->canEdit($member);
    }
}
