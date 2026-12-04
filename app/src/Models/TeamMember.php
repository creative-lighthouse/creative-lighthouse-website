<?php

namespace App\Models;

use Override;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\ListboxField;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Forms\TabSet;
use SilverStripe\Forms\TextField;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;

/**
 * Teammitglied (Person) in Collective und/oder Verein – mit eigener Rolle je Bereich
 * und beliebig vielen Firmen im Kollektiv.
 *
 * Kann an Portfolio-Einträgen ausgewählt werden – das wird derzeit bewusst NICHT öffentlich angezeigt,
 * sondern dient erst einmal der internen Zuordnung (später z. B. für Team-Seiten oder Profil-Portfolios).
 * Wie der Name dann öffentlich erscheint, legt NameVisibility fest (getPublicName).
 *
 * @property ?string $FirstName
 * @property ?string $LastName
 * @property ?string $NameVisibility
 * @property bool $InCollective
 * @property ?string $RoleCollective
 * @property bool $InVerein
 * @property ?string $RoleVerein
 * @property int $Sort
 * @property int $PhotoID
 * @method \SilverStripe\Assets\Image Photo()
 * @method \SilverStripe\ORM\ManyManyList|\App\Models\CollectiveMember[] CollectiveMembers()
 * @method \SilverStripe\ORM\ManyManyList|\App\Models\Project[] Projects()
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class TeamMember extends DataObject
{
    /** Auswahl „Aktiv in“ im CMS – gespeichert in InCollective / InVerein */
    public const ACTIVE_IN = [
        'both' => 'Collective und Verein',
        'collective' => 'Nur Collective',
        'verein' => 'Nur Verein',
    ];

    public const NAME_VISIBILITY = [
        'full' => 'Ganzer Name (z. B. „Steffen Kahl“)',
        'first' => 'Nur Vorname (z. B. „Steffen“)',
        'none' => 'Kein Name – nur Rolle und Foto',
    ];

    private static $table_name = 'TeamMember';
    private static $singular_name = 'Teammitglied';
    private static $plural_name = 'Teammitglieder';
    private static $default_sort = 'Sort ASC, LastName ASC, FirstName ASC';

    private static $db = [
        'FirstName' => 'Varchar(100)',
        'LastName' => 'Varchar(100)',
        'NameVisibility' => "Enum('full,first,none', 'full')",
        'InCollective' => 'Boolean',
        'RoleCollective' => 'Varchar(255)',
        'InVerein' => 'Boolean',
        'RoleVerein' => 'Varchar(255)',
        'Sort' => 'Int',
    ];

    private static $has_one = [
        'Photo' => Image::class,
    ];

    private static $many_many = [
        'CollectiveMembers' => CollectiveMember::class,
    ];

    private static $belongs_many_many = [
        'Projects' => Project::class,
    ];

    private static $owns = [
        'Photo',
    ];

    private static $summary_fields = [
        'Photo.CMSThumbnail' => 'Foto',
        'Title' => 'Name',
        'PublicNameLabel' => 'Öffentlich als',
        'RolesLabel' => 'Rollen',
        'CompaniesLabel' => 'Firmen im Kollektiv',
        'Projects.Count' => 'Einträge',
    ];

    private static $searchable_fields = [
        'FirstName',
        'LastName',
    ];

    #[Override]
    public function getCMSFields()
    {
        $fields = FieldList::create(TabSet::create('Root'));
        $fields->addFieldsToTab('Root.Main', [
            TextField::create('FirstName', 'Vorname *'),
            TextField::create('LastName', 'Nachname'),
            OptionsetField::create('NameVisibility', 'Öffentlich sichtbarer Name', self::NAME_VISIBILITY)
                ->setDescription('Gilt überall, wo die Person später öffentlich erscheint (z. B. Team-Seite). '
                    . 'Derzeit werden Teammitglieder noch nirgends öffentlich gezeigt.'),
            UploadField::create('Photo', 'Foto (optional)')
                ->setFolderName('Team')
                ->setAllowedFileCategories('image/supported'),

            // Bereich als Auswahl; Rollen und Firmen erscheinen passend dazu (Display Logic)
            DropdownField::create('ActiveIn', 'Aktiv in', self::ACTIVE_IN),
            TextField::create('RoleCollective', 'Rolle im Collective')
                ->setDescription('z. B. „Kamera & Schnitt“ oder „Inhaber Music and Light Ahrensburg“.')
                ->displayUnless('ActiveIn')->isEqualTo('verein')->end(),
            ListboxField::create('CollectiveMembers', 'Firmen im Kollektiv', CollectiveMember::get()->map('ID', 'Title'))
                ->setDescription('Eine Person kann zu mehreren Firmen gehören. Firmen werden unter „Kollektiv & Team“ gepflegt.')
                ->displayUnless('ActiveIn')->isEqualTo('verein')->end(),
            TextField::create('RoleVerein', 'Rolle im Verein')
                ->setDescription('z. B. „Vorstand“ oder „Leitung Ottos Halloweenhaus“.')
                ->displayUnless('ActiveIn')->isEqualTo('collective')->end(),
        ]);
        return $fields;
    }

    #[Override]
    public function validate(): ValidationResult
    {
        $result = parent::validate();
        if (!trim((string) $this->FirstName)) {
            $result->addFieldError('FirstName', 'Bitte einen Vornamen angeben.');
        }
        if (!$this->InCollective && !$this->InVerein) {
            $result->addFieldError('ActiveIn', 'Bitte einen Bereich auswählen.');
        }
        return $result;
    }

    /** Neue Teammitglieder sind zunächst in beiden Bereichen aktiv */
    #[Override]
    public function populateDefaults()
    {
        parent::populateDefaults();
        $this->InCollective = true;
        $this->InVerein = true;
        return $this;
    }

    /** Wert der Auswahl „Aktiv in“ aus den beiden Feldern */
    public function getActiveIn(): string
    {
        return match (true) {
            $this->InCollective && !$this->InVerein => 'collective',
            $this->InVerein && !$this->InCollective => 'verein',
            default => 'both',
        };
    }

    /** Speichert die Auswahl „Aktiv in“ in InCollective / InVerein (wird beim Speichern des Formulars aufgerufen) */
    public function setActiveIn(?string $value): static
    {
        $this->InCollective = in_array($value, ['both', 'collective'], true);
        $this->InVerein = in_array($value, ['both', 'verein'], true);
        return $this;
    }

    /** Ganzer Name – für das CMS (Auswahllisten, Übersicht) */
    #[Override]
    public function getTitle()
    {
        return trim($this->FirstName . ' ' . $this->LastName);
    }

    /** Name für die Website je nach Einstellung – leer, wenn kein Name gezeigt werden soll */
    public function getPublicName(): string
    {
        return match ($this->NameVisibility) {
            'first' => trim((string) $this->FirstName),
            'none' => '',
            default => $this->getTitle(),
        };
    }

    public function getPublicNameLabel(): string
    {
        return $this->getPublicName() ?: '(kein Name)';
    }

    /** Rolle im jeweiligen Bereich (collective / verein), leer wenn dort nicht aktiv */
    public function RoleIn(string $area): string
    {
        return match ($area) {
            'collective' => $this->InCollective ? (string) $this->RoleCollective : '',
            'verein' => $this->InVerein ? (string) $this->RoleVerein : '',
            default => '',
        };
    }

    public function getRolesLabel(): string
    {
        $roles = [];
        if ($this->InCollective) {
            $roles[] = 'Collective' . ($this->RoleCollective ? ': ' . $this->RoleCollective : '');
        }
        if ($this->InVerein) {
            $roles[] = 'Verein' . ($this->RoleVerein ? ': ' . $this->RoleVerein : '');
        }
        return implode(' · ', $roles);
    }

    public function getCompaniesLabel(): string
    {
        return implode(', ', $this->CollectiveMembers()->column('Title'));
    }

    public function canView($member = null)
    {
        // Noch nicht öffentlich: nur im CMS sichtbar
        return Permission::check('CMS_ACCESS_CMSMain', 'any', $member);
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
