<?php

namespace App\Models;

use App\Pages\ProjectsPage;
use App\Services\PlaceholderImage;
use DateTimeImmutable;
use DateTimeZone;
use IntlDateFormatter;
use Override;
use UncleCheese\DisplayLogic\Forms\Wrapper as DisplayLogicWrapper;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use SilverStripe\Forms\ListboxField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TabSet;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\TimeField;
use SilverStripe\LinkField\Form\MultiLinkField;
use SilverStripe\LinkField\Models\Link;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Permission;
use SilverStripe\Versioned\Versioned;
use SilverStripe\View\Parsers\URLSegmentFilter;

/**
 * Ein Eintrag im Portfolio eines Bereichs: Projekt, Produktion, Veranstaltung oder Software.
 *
 * Felder orientieren sich an MuchowMedia (Datum, Kunde, Ort, Kategorien, Kollegen, Links, Galerie)
 * und Music and Light Ahrensburg (Datum mit Uhrzeit, Veranstalter, Ort).
 *
 * Status: „Geplant“ wird automatisch zu „Läuft gerade“ und danach zu „Abgeschlossen“, sobald das
 * Datum erreicht bzw. vorbei ist (getEffectiveStatus) – ganz ohne Cronjob.
 *
 * URL: /<bereich>/projekte/<slug>, der Slug wird aus dem Titel erzeugt (ä → ae …) und ist pro Übersicht eindeutig.
 *
 * @property int $Version
 * @property ?string $Title
 * @property ?string $URLSegment
 * @property ?string $Subtitle
 * @property ?string $Description
 * @property ?string $Status
 * @property bool $Featured
 * @property ?string $StartDate
 * @property ?string $StartTime
 * @property ?string $EndDate
 * @property ?string $EndTime
 * @property ?string $DateText
 * @property ?string $ClientRole
 * @property ?string $ClientName
 * @property ?string $ClientURL
 * @property ?string $Location
 * @property ?string $VideoURL
 * @property int $ParentID
 * @property int $ImageID
 * @property int $LogoID
 * @method \App\Pages\ProjectsPage Parent()
 * @method \SilverStripe\Assets\Image Image()
 * @method \SilverStripe\Assets\Image Logo()
 * @method \SilverStripe\ORM\DataList|\SilverStripe\LinkField\Models\Link[] Links()
 * @method \SilverStripe\ORM\ManyManyList|\SilverStripe\Assets\Image[] Gallery()
 * @method \SilverStripe\ORM\ManyManyList|\App\Models\ProjectCategory[] Categories()
 * @method \SilverStripe\ORM\ManyManyList|\App\Models\ProjectPartner[] Partners()
 * @method \SilverStripe\ORM\ManyManyList|\App\Models\CollectiveMember[] Members()
 * @method \SilverStripe\ORM\ManyManyList|\App\Models\TeamMember[] TeamMembers()
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\Versioned
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class Project extends DataObject
{
    public const STATUSES = [
        'upcoming' => 'Geplant',
        'ongoing' => 'In Arbeit',
        'completed' => 'Abgeschlossen',
    ];

    public const CLIENT_ROLES = [
        'client' => 'Kunde',
        'organizer' => 'Veranstalter',
        'partner' => 'Partner',
    ];

    private static $table_name = 'Project';
    private static $singular_name = 'Portfolio-Eintrag';
    private static $plural_name = 'Portfolio-Einträge';
    private static $default_sort = 'StartDate DESC, ID DESC';

    private static $extensions = [
        Versioned::class,
    ];

    private static $db = [
        'Title' => 'Varchar(255)',
        'URLSegment' => 'Varchar(255)',
        'Subtitle' => 'Varchar(255)',
        'Description' => 'HTMLText',
        'Status' => "Enum('upcoming,ongoing,completed', 'completed')",
        'Featured' => 'Boolean',
        'StartDate' => 'Date',
        'StartTime' => 'Time',
        'EndDate' => 'Date',
        'EndTime' => 'Time',
        'DateText' => 'Varchar(100)',
        'ClientRole' => "Enum('client,organizer,partner', 'client')",
        'ClientName' => 'Varchar(255)',
        'ClientURL' => 'Varchar(255)',
        'Location' => 'Varchar(255)',
        'VideoURL' => 'Varchar(255)',
    ];

    private static $has_one = [
        'Parent' => ProjectsPage::class,
        'Image' => Image::class,
        'Logo' => Image::class,
    ];

    private static $has_many = [
        'Links' => Link::class . '.Owner',
    ];

    private static $many_many = [
        'Gallery' => Image::class,
        'Categories' => ProjectCategory::class,
        'Partners' => ProjectPartner::class,
        'Members' => CollectiveMember::class,
        'TeamMembers' => TeamMember::class,
    ];

    private static $many_many_extraFields = [
        'Gallery' => ['SortOrder' => 'Int'],
    ];

    private static $owns = [
        'Image',
        'Logo',
        'Gallery',
        'Links',
    ];

    private static $cascade_deletes = [
        'Links',
    ];

    private static $cascade_duplicates = [
        'Links',
    ];

    /**
     * Kategorien (Slug), deren Einträge als Veranstaltung für Suchmaschinen ausgezeichnet werden
     * (schema.org/Event, siehe getEventSchema).
     */
    private static array $event_categories = ['veranstaltung', 'workshop'];

    private static $casting = [
        'EventSchema' => 'HTMLFragment',
    ];

    private static $indexes = [
        'URLSegment' => true,
        'StartDate' => true,
    ];

    private static $summary_fields = [
        'Image.CMSThumbnail' => 'Bild',
        'Title' => 'Titel',
        'StatusLabel' => 'Status',
        'DateLabel' => 'Datum',
        'ClientName' => 'Kunde / Veranstalter',
        'PublishStateLabel' => 'Sichtbarkeit',
    ];

    private static $searchable_fields = [
        'Title',
        'ClientName',
        'Location',
    ];

    // -----------------------------------------------------------------------------------------
    // CMS
    // -----------------------------------------------------------------------------------------

    #[Override]
    public function getCMSFields()
    {
        $holder = $this->Parent();
        $base = $holder->exists() ? rtrim($holder->AbsoluteLink(), '/') . '/' : '…/projekte/';

        $statusNote = '';
        if ($this->Status === 'upcoming' && $this->getEffectiveStatus() !== 'upcoming') {
            $statusNote = ' Dieser Eintrag wird wegen des Datums gerade als „' . $this->getStatusLabel() . '“ angezeigt.';
        }

        $fields = FieldList::create(TabSet::create('Root'));

        // Gepflegt unter „Portfolio“ → „Einträge“: hier wird der Bereich gewählt
        $portfolios = [];
        foreach (ProjectsPage::get() as $page) {
            $portfolios[$page->ID] = $page->getArea()?->Title ?? $page->Title;
        }
        $fields->addFieldToTab('Root.Main', DropdownField::create('ParentID', 'Bereich *', $portfolios)
            ->setEmptyString('Bitte wählen …')
            ->setDescription('In welchem Portfolio der Eintrag erscheint.'));

        $fields->addFieldsToTab('Root.Main', [
            TextField::create('Title', 'Titel *'),
            TextField::create('URLSegment', 'URL')
                ->setDescription($this->URLSegment
                    ? 'Adresse: ' . htmlspecialchars($base . $this->URLSegment)
                    : 'Wird beim Speichern automatisch aus dem Titel erzeugt (z. B. „ottos-halloweenhaus“).'),
            TextField::create('Subtitle', 'Untertitel')
                ->setDescription('Eine Zeile für die Kachel in der Übersicht, z. B. „Fitnessvideos für TUI“.'),
            DropdownField::create('Status', 'Status', self::STATUSES),
            // Hinweis nur bei „Geplant“ (Display Logic blendet ihn beim Umschalten ein/aus)
            DisplayLogicWrapper::create(LiteralField::create('StatusNote', '<div class="form-group field">'
                . '<div class="form__field-label"></div><div class="form__field-holder"><p class="form__field-description form-text">'
                . '„Geplant“ wird am Termin automatisch zu „Läuft gerade“ und danach zu „Abgeschlossen“. '
                . 'Dafür im Tab „Datum & Details“ ein Datum angeben.' . $statusNote . '</p></div></div>'))
                ->displayIf('Status')->isEqualTo('upcoming')->end(),
            CheckboxField::create('Featured', 'Hervorheben (doppelt breite Kachel in der Übersicht)'),
            UploadField::create('Image', 'Titelbild')
                ->setFolderName('Portfolio')
                ->setAllowedFileCategories('image/supported')
                ->setDescription('Wird in der Übersicht im eigenen Seitenverhältnis gezeigt (sehr hohe oder flache Bilder werden etwas beschnitten). '
                    . 'Ohne Bild erscheint ein Platzhalter in den Farben des Bereichs.'),
            UploadField::create('Logo', 'Projektlogo')
                ->setFolderName('Portfolio/Logos')
                ->setAllowedExtensions(['png', 'webp'])
                ->setDescription('Optional, z. B. das Logo einer Veranstaltung. Erscheint unten links auf dem Titelbild – '
                    . 'helle oder weiße Logos mit transparentem Hintergrund (PNG) wirken am besten.'),
            HTMLEditorField::create('Description', 'Beschreibung *')->setRows(14),
        ]);

        $fields->addFieldsToTab('Root.Details', [
            HeaderField::create('DateHeader', 'Datum', 3),
            DateField::create('StartDate', 'Datum (Beginn)')
                ->setDescription('Bei Veranstaltungen nötig, damit der Status automatisch wechselt.'),
            // Uhrzeiten und Enddatum erst, wenn es einen Beginn gibt
            TimeField::create('StartTime', 'Uhrzeit (Beginn, optional)')
                ->displayIf('StartDate')->isNotEmpty()->end(),
            DateField::create('EndDate', 'Datum (Ende, optional)')
                ->setDescription('Nur bei mehrtägigen Projekten.')
                ->displayIf('StartDate')->isNotEmpty()->end(),
            TimeField::create('EndTime', 'Uhrzeit (Ende, optional)')
                ->setDescription('Ohne Enddatum: Ende am selben Tag, z. B. 10:00–16:00 Uhr.')
                ->displayIf('StartDate')->isNotEmpty()->end(),
            TextField::create('DateText', 'Zeitraum als Text (optional)')
                ->setDescription('Ersetzt die Datumsanzeige, z. B. „Sommer 2021“ oder „Dreh im Februar 2023, Veröffentlichung 2024“. Das Datum oben wird trotzdem zum Sortieren genutzt.'),

            HeaderField::create('ClientHeader', 'Kunde & Ort', 3),
            DropdownField::create('ClientRole', 'Bezeichnung', self::CLIENT_ROLES),
            TextField::create('ClientName', 'Name')
                ->setDescription('z. B. „TUI“, „Tabaja School of Dancing“ oder „Privat“.'),
            TextField::create('ClientURL', 'Website (optional)')->setAttribute('placeholder', 'https://…')
                ->displayIf('ClientName')->isNotEmpty()->end(),
            TextField::create('Location', 'Ort')
                ->setDescription('z. B. „St. Johanneskirche, Ahrensburg“.'),

            HeaderField::create('TagHeader', 'Einordnung', 3),
            ListboxField::create('Categories', 'Kategorien', ProjectCategory::get()->map('ID', 'Title'))
                ->setDescription('Neue Kategorien unter „Portfolio“ in der linken Leiste anlegen. Sie erscheinen als Filter in der Übersicht.'),
        ]);

        if ($this->isEvent() && !$this->getEventSchema()) {
            $fields->addFieldToTab('Root.Details', LiteralField::create('EventHint', '<p class="alert alert-warning">'
                . 'Dieser Eintrag ist eine Veranstaltung. Damit Google ihn als Veranstaltung anzeigen kann, '
                . 'bitte <strong>Datum (Beginn)</strong> und <strong>Ort</strong> angeben.</p>'), 'DateHeader');
        }

        // Wer war dabei? Mitglieder des Kollektivs nur bei Einträgen im Collective (folgt der Bereichs-Auswahl)
        $members = ListboxField::create('Members', 'Mitglieder des Kollektivs', CollectiveMember::get()->map('ID', 'Title'))
            ->setDescription('Werden auf der Projektseite mit Logo als „Umgesetzt von“ gezeigt. Gepflegt unter „Kollektiv & Team“.');
        $logic = null;
        foreach ($portfolios as $id => $title) {
            if (ProjectsPage::get()->byID($id)?->getArea()?->Theme !== 'verein') {
                $logic = $logic ? $logic->orIf('ParentID')->isEqualTo((string) $id) : $members->displayIf('ParentID')->isEqualTo((string) $id);
            }
        }
        $logic?->end();
        $people = [$members];
        $teamQuery = TeamMember::get()->filterAny(['InCollective' => true, 'InVerein' => true]);
        $people[] = ListboxField::create('TeamMembers', 'Teammitglieder', $teamQuery->map('ID', 'Title'))
            ->setDescription('Nur intern – wird derzeit nicht öffentlich angezeigt.');
        $people[] = ListboxField::create('Partners', 'Externe Beteiligte', ProjectPartner::get()->map('ID', 'Title'))
            ->setDescription('Kolleg:innen und Firmen außerhalb des Kollektivs (öffentlich als „Beteiligt“). Gepflegt unter „Portfolio“.');
        $fields->addFieldsToTab('Root.People', $people);

        $fields->addFieldsToTab('Root.Medien', [
            UploadField::create('Gallery', 'Galerie')
                ->setFolderName('Portfolio')
                ->setAllowedFileCategories('image/supported')
                ->setIsMultiUpload(true)
                ->setDescription('Weitere Bilder, auf der Projektseite als Galerie mit Großansicht.'),
            TextField::create('VideoURL', 'Video (YouTube oder Vimeo)')
                ->setAttribute('placeholder', 'https://youtu.be/…')
                ->setDescription('Wird erst nach einem Klick geladen (Datenschutz).'),
            MultiLinkField::create('Links', 'Links')
                ->setDescription('z. B. zum Video, zur Veranstaltung oder zur Website des Projekts.'),
        ]);

        if ($this->isInDB() && $holder->exists()) {
            $fields->addFieldToTab('Root.Main', LiteralField::create(
                'PreviewLink',
                '<p class="alert alert-info">Öffentliche Adresse (nach dem Veröffentlichen): <a href="'
                . htmlspecialchars($this->Link()) . '" target="_blank" rel="noopener">' . htmlspecialchars($this->Link()) . '</a></p>'
            ), 'Title');
        }

        $fields->fieldByName('Root.Main')?->setTitle('Inhalt');
        $fields->fieldByName('Root.Details')?->setTitle('Datum & Details');
        $fields->fieldByName('Root.People')?->setTitle('Beteiligte');
        $fields->fieldByName('Root.Medien')?->setTitle('Galerie, Video & Links');

        $this->extend('updateCMSFields', $fields);
        return $fields;
    }

    #[Override]
    public function validate(): ValidationResult
    {
        $result = parent::validate();

        if (!$this->ParentID) {
            $result->addFieldError('ParentID', 'Bitte das Portfolio (den Bereich) wählen.');
        }
        if (!trim((string) $this->Title)) {
            $result->addFieldError('Title', 'Bitte einen Titel angeben.');
        }
        if (!trim(strip_tags((string) $this->Description))) {
            $result->addFieldError('Description', 'Bitte eine Beschreibung angeben.');
        }
        if ($this->StartDate && $this->EndDate && $this->EndDate < $this->StartDate) {
            $result->addFieldError('EndDate', 'Das Ende liegt vor dem Beginn.');
        }
        if ($this->VideoURL && !$this->getVideoEmbedURL()) {
            $result->addFieldError('VideoURL', 'Bitte einen Link zu YouTube oder Vimeo angeben.');
        }

        return $result;
    }

    #[Override]
    protected function onBeforeWrite()
    {
        parent::onBeforeWrite();

        $this->URLSegment = $this->uniqueSlug($this->URLSegment ?: (string) $this->Title);

        // Vergangene Termine auch in der Datenbank abschließen (Anzeige rechnet ohnehin selbst)
        if ($this->Status === 'upcoming' && $this->getEffectiveStatus() === 'completed') {
            $this->Status = 'completed';
        }
    }

    /**
     * Deutscher URL-Slug: Umlaute als ae/oe/ue, „&“ als „und“ – „Licht & Bühne“ → „licht-und-buehne“.
     */
    public static function slugify(string $source): string
    {
        $source = strtr($source, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', 'ß' => 'ss', '&' => ' und ', '+' => ' und ']);
        return (string) URLSegmentFilter::create()->filter($source);
    }

    /**
     * Schöner, eindeutiger Slug: „Ottos Halloweenhaus 2026“ → „ottos-halloweenhaus-2026“.
     * Kollidiert er mit einem anderen Eintrag derselben Übersicht, wird -2, -3 … angehängt.
     */
    private function uniqueSlug(string $source): string
    {
        $slug = self::slugify($source) ?: 'projekt';

        $taken = fn(string $candidate): bool => Versioned::withVersionedMode(function () use ($candidate) {
            Versioned::set_stage(Versioned::DRAFT);
            return self::get()
                ->filter(['ParentID' => $this->ParentID, 'URLSegment' => $candidate])
                ->exclude('ID', $this->ID ?: 0)
                ->exists();
        });

        $candidate = $slug;
        $i = 2;
        while ($taken($candidate)) {
            $candidate = $slug . '-' . $i++;
        }
        return $candidate;
    }

    // -----------------------------------------------------------------------------------------
    // Status & Datum
    // -----------------------------------------------------------------------------------------

    /** Beginn als Zeitstempel (oder null ohne Datum) */
    private function startMoment(): ?int
    {
        return $this->StartDate ? strtotime($this->StartDate . ' ' . ($this->StartTime ?: '00:00:00')) : null;
    }

    /** Ende als Zeitstempel: Enddatum bzw. Beginn, mit Endzeit oder bis Tagesende */
    private function endMoment(): ?int
    {
        if (!$this->StartDate) {
            return null;
        }
        return strtotime(($this->EndDate ?: $this->StartDate) . ' ' . ($this->EndTime ?: '23:59:59'));
    }

    /**
     * Status, wie er angezeigt wird: Geplante Termine laufen am Tag selbst und sind danach abgeschlossen.
     */
    public function getEffectiveStatus(): string
    {
        $status = $this->Status ?: 'completed';
        if ($status === 'upcoming' && ($start = $this->startMoment())) {
            $now = DBDatetime::now()->getTimestamp();
            if ($now > $this->endMoment()) {
                return 'completed';
            }
            if ($now >= $start) {
                return 'ongoing';
            }
        }
        return $status;
    }

    /** Läuft ein geplanter Termin genau jetzt? (Anzeige „Läuft gerade“ statt „In Arbeit“) */
    public function getIsRunning(): bool
    {
        return $this->Status === 'upcoming' && $this->getEffectiveStatus() === 'ongoing';
    }

    public function getStatusLabel(): string
    {
        if ($this->getIsRunning()) {
            return 'Läuft gerade';
        }
        return self::STATUSES[$this->getEffectiveStatus()] ?? '';
    }

    private static function fmt(string $date, string $pattern): string
    {
        $formatter = new IntlDateFormatter('de_DE', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, $pattern);
        return (string) $formatter->format(strtotime($date));
    }

    private static function time(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '';
    }

    /**
     * Ausführliche Datumsangabe für die Projektseite, z. B.
     * „12. April 2025, 18:00 Uhr“, „26.–27. April 2025“, „30. April – 2. Mai 2025“ oder der Freitext.
     */
    public function getDateLabel(): string
    {
        if ($this->DateText) {
            return (string) $this->DateText;
        }
        if (!$this->StartDate) {
            return '';
        }

        $start = $this->StartDate;
        $end = $this->EndDate && $this->EndDate !== $start ? $this->EndDate : null;
        $t1 = self::time($this->StartTime);
        $t2 = self::time($this->EndTime);

        if (!$end) {
            $label = self::fmt($start, 'd. MMMM y');
            if ($t1 && $t2) {
                return "{$label}, {$t1}–{$t2} Uhr";
            }
            return $t1 ? "$label, $t1 Uhr" : $label;
        }

        if ($t1 || $t2) {
            return self::fmt($start, 'd. MMMM y') . ($t1 ? ", $t1 Uhr" : '')
                . ' – ' . self::fmt($end, 'd. MMMM y') . ($t2 ? ", $t2 Uhr" : '');
        }
        if (substr($start, 0, 7) === substr($end, 0, 7)) {
            return self::fmt($start, 'd.') . '–' . self::fmt($end, 'd. MMMM y');
        }
        if (substr($start, 0, 4) === substr($end, 0, 4)) {
            return self::fmt($start, 'd. MMMM') . ' – ' . self::fmt($end, 'd. MMMM y');
        }
        return self::fmt($start, 'd. MMMM y') . ' – ' . self::fmt($end, 'd. MMMM y');
    }

    /** Kurzes Datum für die Kachel: bei Terminen der Tag, sonst Monat und Jahr */
    public function getDateShort(): string
    {
        if ($this->DateText) {
            return (string) $this->DateText;
        }
        if (!$this->StartDate) {
            return '';
        }
        return $this->getEffectiveStatus() === 'completed'
            ? self::fmt($this->StartDate, 'MMMM y')
            : self::fmt($this->StartDate, 'd. MMMM y');
    }

    /** Kalenderblatt für anstehende Termine: Tag + Monat */
    public function getBadgeDay(): string
    {
        return $this->StartDate ? self::fmt($this->StartDate, 'd') : '';
    }

    public function getBadgeMonth(): string
    {
        return $this->StartDate ? rtrim(self::fmt($this->StartDate, 'MMM'), '.') : '';
    }

    /** ISO-Datum für <time datetime="…"> */
    public function getStartISO(): string
    {
        return $this->StartDate ? $this->StartDate . ($this->StartTime ? 'T' . self::time($this->StartTime) : '') : '';
    }

    /**
     * Sortierschlüssel für die Übersicht: geplante Termine zuerst (der nächste oben),
     * dann laufende, dann abgeschlossene (neueste oben).
     */
    public function getSortKey(): string
    {
        $status = $this->getEffectiveStatus();
        $time = $this->startMoment() ?? 0;
        $group = ['upcoming' => 1, 'ongoing' => 2, 'completed' => 3][$status] ?? 3;
        // Geplante aufsteigend, andere absteigend (ohne Datum ans Ende der Gruppe)
        $value = $status === 'upcoming'
            ? ($time ?: PHP_INT_MAX >> 1)
            : (PHP_INT_MAX >> 1) - ($time ?: 0);
        return sprintf('%d-%020d-%010d', $group, $value, $this->ID);
    }

    // -----------------------------------------------------------------------------------------
    // Darstellung
    // -----------------------------------------------------------------------------------------

    public function Link(?string $action = null): string
    {
        $holder = $this->Parent();
        return $holder->exists()
            ? Controller::join_links($holder->Link(), $this->URLSegment, $action)
            : '';
    }

    public function AbsoluteLink(): string
    {
        return $this->Parent()->exists()
            ? Controller::join_links($this->Parent()->AbsoluteLink(), $this->URLSegment)
            : '';
    }

    public function getClientLabel(): string
    {
        return self::CLIENT_ROLES[$this->ClientRole] ?? 'Kunde';
    }

    /**
     * Titelbild für die Darstellung: das hochgeladene Bild oder ein Platzhalter in den Farben des Bereichs.
     */
    public function getCoverImage(): Image
    {
        $image = $this->Image();
        if ($image->exists()) {
            return $image;
        }
        $holder = $this->Parent();
        $theme = $holder->exists() ? $holder->getArea()?->Theme : null;
        return PlaceholderImage::forTheme($theme, (int) $this->ID);
    }

    /** Hat der Eintrag nur den Platzhalter? */
    public function getHasPlaceholderImage(): bool
    {
        return !$this->Image()->exists();
    }

    /**
     * Bild für die Kachel: eigenes Seitenverhältnis (Masonry), aber nicht extrem hoch oder flach.
     */
    public function CardImage(int $width = 900): mixed
    {
        $image = $this->getCoverImage();
        if (!$image->exists() || !$image->getWidth()) {
            return null;
        }
        $ratio = $image->getHeight() / $image->getWidth();
        $clamped = max(0.56, min(1.4, $ratio));
        if (abs($clamped - $ratio) < 0.01) {
            return $image->ScaleMaxWidth($width);
        }
        return $image->Fill($width, (int) round($width * $clamped));
    }

    // -----------------------------------------------------------------------------------------
    // Suchmaschinen
    // -----------------------------------------------------------------------------------------

    /** Ist der Eintrag eine Veranstaltung (Kategorie aus event_categories)? */
    public function isEvent(): bool
    {
        $slugs = (array) static::config()->get('event_categories');
        return $slugs && array_intersect($slugs, $this->Categories()->column('Slug'));
    }

    /** Datum + Uhrzeit als ISO 8601 mit deutscher Zeitzone, ohne Uhrzeit nur das Datum */
    private static function isoMoment(string $date, ?string $time): string
    {
        if (!$time) {
            return $date;
        }
        return (new DateTimeImmutable("$date $time", new DateTimeZone('Europe/Berlin')))->format('Y-m-d\TH:iP');
    }

    /**
     * Ort als schema.org/Place. Das Feld ist Freitext, daher nach Kommas zerlegt:
     * „St. Johanneskirche, Ahrensburg“ → Name + Ort; „Halle, Hauptstr. 1, 22926 Ahrensburg“ → Name, Straße, PLZ, Ort;
     * „Schmalenbeck“ → Name und Ort.
     */
    private static function placeSchema(string $location): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $location))));
        $address = ['@type' => 'PostalAddress'];
        $locality = (string) end($parts);
        if (preg_match('/^(\d{5})\s+(.+)$/', $locality, $m)) {
            $address['postalCode'] = $m[1];
            $locality = $m[2];
        }
        if (count($parts) > 2) {
            $address['streetAddress'] = implode(', ', array_slice($parts, 1, -1));
        }
        $address['addressLocality'] = $locality;
        $address['addressCountry'] = 'DE';

        return ['@type' => 'Place', 'name' => $parts[0] ?? $location, 'address' => $address];
    }

    /**
     * Strukturierte Daten (JSON-LD, schema.org/Event) für Veranstaltungen – damit Google sie als
     * Veranstaltung erkennt. Nur mit Datum und Ort (Pflichtangaben bei Google), sonst null.
     */
    public function getEventSchema(): ?string
    {
        if (!$this->StartDate || !trim((string) $this->Location) || !$this->isEvent()) {
            return null;
        }

        $location = trim((string) $this->Location);
        $event = [
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => (string) $this->Title,
            'url' => $this->AbsoluteLink(),
            'startDate' => self::isoMoment((string) $this->StartDate, $this->StartTime),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => self::placeSchema($location),
        ];

        if ($this->EndDate || $this->EndTime) {
            $event['endDate'] = self::isoMoment((string) ($this->EndDate ?: $this->StartDate), $this->EndTime);
        }

        $description = $this->Subtitle ?: $this->dbObject('Description')->Summary(40);
        if ($description) {
            $event['description'] = (string) $description;
        }

        // Google empfiehlt mehrere Seitenverhältnisse; den Platzhalter lassen wir weg
        $image = $this->Image();
        if ($image->exists()) {
            $event['image'] = array_values(array_filter([
                $image->Fill(1600, 900)?->getAbsoluteURL(),
                $image->Fill(1600, 1200)?->getAbsoluteURL(),
                $image->Fill(1200, 1200)?->getAbsoluteURL(),
            ]));
        }

        if ($this->ClientRole === 'organizer' && $this->ClientName) {
            $event['organizer'] = array_filter([
                '@type' => 'Organization',
                'name' => (string) $this->ClientName,
                'url' => $this->ClientURL ?: null,
            ]);
        }

        return '<script type="application/ld+json">'
            . json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR)
            . '</script>';
    }

    /** Galeriebilder in der gespeicherten Reihenfolge */
    public function SortedGallery()
    {
        return $this->Gallery()->sort(['SortOrder' => 'ASC', 'ID' => 'ASC']);
    }

    /**
     * Durchsuchbarer Text für die Suche der Übersicht (ProjectsPage::FilteredProjects): Titel, Untertitel, Kunde, Ort, Zeitraum,
     * Kategorien, Beteiligte und der Anfang der Beschreibung. Teammitglieder bleiben bewusst außen vor.
     */
    public function getSearchText(): string
    {
        $parts = [
            $this->Title,
            $this->Subtitle,
            $this->ClientName,
            $this->Location,
            $this->DateText,
            $this->getDateShort(),
            implode(' ', $this->Categories()->column('Title')),
            implode(' ', $this->Members()->column('Title')),
            implode(' ', $this->Partners()->column('Title')),
            mb_substr(trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $this->Description))), 0, 600),
        ];
        return trim(implode(' ', array_filter(array_map('strval', $parts))));
    }

    /**
     * Video-URL zum Einbetten (YouTube ohne Cookies, Vimeo mit „Do not track“) oder null.
     */
    public function getVideoEmbedURL(): ?string
    {
        $url = trim((string) $this->VideoURL);
        if (!$url) {
            return null;
        }
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([\w-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0';
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1';
        }
        return null;
    }

    public function getVideoProvider(): string
    {
        return str_contains((string) $this->getVideoEmbedURL(), 'vimeo') ? 'Vimeo' : 'YouTube';
    }

    /**
     * Weitere Einträge derselben Übersicht – bevorzugt mit gemeinsamen Kategorien.
     */
    public function Related(int $limit = 3): ArrayList
    {
        $holder = $this->Parent();
        if (!$holder->exists()) {
            return ArrayList::create();
        }
        $mine = $this->Categories()->column('ID');
        $others = $holder->Projects()->exclude('ID', $this->ID)->toArray();

        usort($others, function (Project $a, Project $b) use ($mine) {
            $sa = count(array_intersect($mine, $a->Categories()->column('ID')));
            $sb = count(array_intersect($mine, $b->Categories()->column('ID')));
            return $sb <=> $sa ?: strcmp($a->getSortKey(), $b->getSortKey());
        });

        return ArrayList::create(array_slice($others, 0, $limit));
    }

    /** Bereich des Eintrags (für die Liste unter „Portfolio“) */
    public function getAreaLabel(): string
    {
        $holder = $this->Parent();
        return $holder->exists() ? (string) ($holder->getArea()?->Title ?? $holder->Title) : '–';
    }

    public function getPublishStateLabel(): string
    {
        if (!$this->isPublished()) {
            return 'Entwurf';
        }
        return $this->isModifiedOnDraft() ? 'Geändert (nicht veröffentlicht)' : 'Veröffentlicht';
    }

    // -----------------------------------------------------------------------------------------
    // Rechte
    // -----------------------------------------------------------------------------------------

    public function canView($member = null)
    {
        // Entwürfe sieht die Öffentlichkeit ohnehin nicht (Versioned liest im Frontend die Live-Tabelle)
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
