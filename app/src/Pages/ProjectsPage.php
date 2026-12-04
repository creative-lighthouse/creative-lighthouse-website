<?php

namespace App\Pages;

use App\Admin\PortfolioAdmin;
use App\Models\CollectiveMember;
use App\Models\Project;
use App\Models\ProjectCategory;
use Normalizer;
use Override;
use Page;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Portfolio-Übersicht eines Bereichs (/collective/projekte, /verein/projekte).
 *
 * Oben die Blöcke der Seite (z. B. der Hero), darunter die Einträge als Masonry mit Filtern.
 * Gerendert wird nur die erste Seite (page_size Einträge); weitere lädt das Frontend beim Scrollen nach
 * (ProjectsPageController::cards). Filter und Suche laufen deshalb serverseitig (FilteredProjects).
 * Die Einträge (App\Models\Project) werden im Tab „Portfolio“ gepflegt und sind unter
 * /<bereich>/projekte/<slug> erreichbar (ProjectsPageController::show).
 *
 * @property ?string $EmptyText
 * @method \SilverStripe\ORM\DataList|\App\Models\Project[] Projects()
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class ProjectsPage extends Page
{
    private static $table_name = 'ProjectsPage';
    private static $singular_name = 'Portfolio';
    private static $plural_name = 'Portfolios';
    private static $description = 'Übersicht der Projekte, Produktionen und Veranstaltungen eines Bereichs';
    private static $cms_icon_class = 'font-icon-p-gallery';
    private static $can_be_root = false;
    private static $allowed_children = [];

    /** Einträge pro nachgeladener Seite */
    private static int $page_size = 12;

    /** Filter → Parameter in der Adresse (?status=upcoming&kategorie=musikvideo&mitglied=…&suche=…) */
    public const FILTER_PARAMS = ['status' => 'status', 'category' => 'kategorie', 'member' => 'mitglied', 'query' => 'suche'];

    private static $db = [
        'EmptyText' => 'Varchar(255)',
    ];

    private static $has_many = [
        'Projects' => Project::class . '.Parent',
    ];

    private static $cascade_deletes = [
        'Projects',
    ];

    #[Override]
    public function getCMSFields()
    {
        $fields = parent::getCMSFields();
        $fields->removeByName('Projects'); // automatisch erzeugter Tab – ersetzt durch „Portfolio“

        $fields->addFieldsToTab('Root.Portfolio', [
            LiteralField::create('ProjectsHint', '<p class="alert alert-info">Die Einträge werden in der linken Leiste unter '
                . '<a href="' . htmlspecialchars(PortfolioAdmin::singleton()->Link()) . '">Portfolio → Einträge</a> gepflegt '
                . '(Bereich „' . htmlspecialchars((string) ($this->getArea()?->Title ?? $this->Title)) . '“, derzeit '
                . $this->Projects()->count() . ' Einträge).</p>'),
            TextField::create('EmptyText', 'Text, wenn (noch) keine Einträge vorhanden sind')
                ->setAttribute('placeholder', 'Hier entstehen gerade unsere ersten Projekte.'),
        ]);
        $fields->fieldByName('Root.Portfolio')?->setTitle('Portfolio');

        return $fields;
    }

    /**
     * Alle (im Frontend: veröffentlichten) Einträge in Anzeige-Reihenfolge:
     * geplante Termine (nächster zuerst), dann laufende, dann abgeschlossene (neueste zuerst).
     */
    public function SortedProjects(): ArrayList
    {
        return ArrayList::create($this->sortedProjectArray());
    }

    /** @var Project[]|null */
    private ?array $sorted = null;

    /**
     * Alle Einträge sortiert. Bilder, Kategorien und Mitglieder werden gesammelt vorgeladen,
     * statt pro Kachel einzeln abgefragt zu werden.
     *
     * @return Project[]
     */
    private function sortedProjectArray(): array
    {
        if ($this->sorted === null) {
            $projects = $this->Projects()->eagerLoad('Image', 'Logo', 'Categories', 'Members')->toArray();
            usort($projects, fn(Project $a, Project $b) => strcmp($a->getSortKey(), $b->getSortKey()));
            $this->sorted = $projects;
        }
        return $this->sorted;
    }

    public function HasProjects(): bool
    {
        return $this->Projects()->exists();
    }

    public function getPageSize(): int
    {
        return max(1, (int) static::config()->get('page_size'));
    }

    /** Kleinschreibung ohne Akzente, ß → ss – wie früher die Suche im Browser („muller“ findet „Müller“) */
    public static function normalizeSearch(string $text): string
    {
        $text = mb_strtolower($text);
        $text = Normalizer::normalize($text, Normalizer::FORM_D) ?: $text;
        return str_replace('ß', 'ss', (string) preg_replace('/\p{Mn}/u', '', $text));
    }

    /**
     * Einträge, die zum Filter passen, in Anzeige-Reihenfolge.
     * Unbekannte Kategorien/Mitglieder ergeben keine Treffer, leere Werte filtern nicht.
     *
     * @param array{status?: string, category?: string, member?: string, query?: string} $filter
     * @return Project[]
     */
    public function FilteredProjects(array $filter): array
    {
        $projects = $this->sortedProjectArray();

        $status = $filter['status'] ?? '';
        if ($status !== '') {
            $projects = array_filter($projects, fn(Project $p) => $p->getEffectiveStatus() === $status);
        }

        $category = $filter['category'] ?? '';
        if ($category !== '') {
            $categoryID = (int) ProjectCategory::get()->find('Slug', $category)?->ID;
            $ids = $categoryID ? $this->Projects()->filter('Categories.ID', $categoryID)->column('ID') : [];
            $projects = array_filter($projects, fn(Project $p) => in_array($p->ID, $ids));
        }

        $member = $filter['member'] ?? '';
        if ($member !== '') {
            $memberIDs = [];
            foreach (CollectiveMember::get() as $m) {
                if ($m->getSlug() === $member) {
                    $memberIDs[] = $m->ID;
                }
            }
            $ids = $memberIDs ? $this->Projects()->filter('Members.ID', $memberIDs)->column('ID') : [];
            $projects = array_filter($projects, fn(Project $p) => in_array($p->ID, $ids));
        }

        // Alle Wörter müssen vorkommen (Titel, Kunde, Ort, Kategorien, Beteiligte, Beschreibung …)
        $words = array_filter(preg_split('/\s+/u', self::normalizeSearch(trim($filter['query'] ?? ''))) ?: []);
        if ($words) {
            $projects = array_filter($projects, function (Project $p) use ($words) {
                $haystack = self::normalizeSearch($p->getSearchText());
                foreach ($words as $word) {
                    if (!str_contains($haystack, $word)) {
                        return false;
                    }
                }
                return true;
            });
        }

        return array_values($projects);
    }

    /** Status-Filter mit Anzahl – nur Status, die auch vorkommen */
    public function StatusFilters(): ArrayList
    {
        $counts = [];
        foreach ($this->Projects() as $project) {
            $status = $project->getEffectiveStatus();
            $counts[$status] = ($counts[$status] ?? 0) + 1;
        }

        $list = ArrayList::create();
        foreach (Project::STATUSES as $key => $label) {
            if (!empty($counts[$key])) {
                $list->push(ArrayData::create(['Key' => $key, 'Title' => $label, 'Count' => $counts[$key]]));
            }
        }
        // Nur eine Sorte Einträge → kein Filter nötig
        return $list->count() > 1 ? $list : ArrayList::create();
    }

    /**
     * Beteiligte Mitglieder des Kollektivs, die in dieser Übersicht vorkommen (mit Logo).
     * Nur sinnvoll, wenn die Auswahl etwas ändert: mehrere Mitglieder oder Einträge ohne Mitglied.
     */
    public function MemberFilters(): ArrayList
    {
        $ids = $this->Projects()->relation('Members')->column('ID');
        if (!$ids) {
            return ArrayList::create();
        }
        $counts = array_count_values(array_map('intval', $ids));
        $withoutMember = false;
        foreach ($this->Projects() as $project) {
            if (!$project->Members()->exists()) {
                $withoutMember = true;
                break;
            }
        }
        if (count($counts) < 2 && !$withoutMember) {
            return ArrayList::create();
        }

        $list = ArrayList::create();
        foreach (CollectiveMember::get()->byIDs(array_keys($counts)) as $member) {
            $list->push(ArrayData::create([
                'Key' => $member->getSlug(),
                'Title' => $member->Title,
                'Logo' => $member->Logo()->exists() ? $member->Logo() : null,
                'Count' => $counts[$member->ID],
            ]));
        }
        return $list;
    }

    /** Kategorien, die in dieser Übersicht vorkommen */
    public function CategoryFilters(): ArrayList
    {
        $ids = $this->Projects()->relation('Categories')->column('ID');
        if (!$ids) {
            return ArrayList::create();
        }
        $list = ArrayList::create();
        foreach (ProjectCategory::get()->byIDs(array_unique($ids)) as $category) {
            $count = count(array_filter($ids, fn($id) => (int) $id === $category->ID));
            $list->push(ArrayData::create(['Key' => $category->Slug, 'Title' => $category->Title, 'Count' => $count]));
        }
        return $list->count() > 1 ? $list : ArrayList::create();
    }
}
