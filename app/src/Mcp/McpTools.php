<?php

namespace App\Mcp;

use App\Models\CollectiveMember;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectPartner;
use App\Models\TeamMember;
use App\Pages\ProjectsPage;
use SilverStripe\Assets\Folder;
use SilverStripe\Assets\Image;
use SilverStripe\Control\Director;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Validation\ValidationException;
use SilverStripe\LinkField\Models\ExternalLink;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;

/**
 * Werkzeuge des MCP-Servers (siehe McpController).
 *
 * Grundsätze: Portfolio-Einträge werden als Entwurf gespeichert (veröffentlichen nur mit publish: true),
 * Bilder werden per URL vom Server geladen, Kategorien und externe Beteiligte bei Bedarf angelegt.
 * Doppelte Einträge werden abgelehnt (mit Hinweis auf die vorhandene ID).
 */
class McpTools
{
    use Injectable;

    public const INSTRUCTIONS = <<<'TXT'
        Datenpflege für die Website von Creative Lighthouse (Kollektiv und Verein aus Ahrensburg, Seite auf Deutsch).
        Ablauf: 1. get_overview für Portfolios, Kategorien, Mitglieder und Team. 2. Quellseiten mit read_webpage lesen
        (liefert Text, Bilder in voller Größe, Videos, strukturierte Daten und Links zu Unterseiten). 3. Mit save_project,
        save_team_member bzw. save_collective_member speichern. Texte auf Deutsch, sachlich und in eigenen Worten
        (nicht 1:1 kopieren), Beschreibung als einfaches HTML (<p>, <strong>, <ul>…). Bilder als URL angeben – der Server
        lädt sie selbst (jpg, png, webp, gif; keine svg). Portfolio-Einträge bleiben Entwürfe, bis publish: true gesetzt
        wird – frage vor dem Veröffentlichen nach. Vorhandene Einträge mit id ändern statt neu anlegen.
        Mitglieder des Kollektivs („members“) gibt es nur bei Einträgen im Bereich Collective.
        TXT;

    private const IMAGE_MAX_BYTES = 15 * 1048576;
    private const IMAGE_TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    private const ALLOWED_HTML = '<p><br><strong><b><em><i><a><ul><ol><li><h2><h3><h4><blockquote>';

    /** @var string[] */
    private array $warnings = [];

    public static function definitions(): array
    {
        $str = fn(string $d) => ['type' => 'string', 'description' => $d];
        $bool = fn(string $d) => ['type' => 'boolean', 'description' => $d];
        $list = fn(string $d) => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => $d];

        return [
            [
                'name' => 'get_overview',
                'title' => 'Überblick',
                'description' => 'Portfolios (je Bereich) mit IDs, Kategorien, Mitglieder des Kollektivs, Teammitglieder und externe Beteiligte. Zuerst aufrufen.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) []],
                'annotations' => ['readOnlyHint' => true],
            ],
            [
                'name' => 'read_webpage',
                'title' => 'Webseite lesen',
                'description' => 'Lädt eine öffentliche Webseite und liefert Titel, Meta-/Open-Graph-Daten, strukturierte Daten (JSON-LD), '
                    . 'den Fließtext, Bild-URLs (größte Variante), Video-Links und alle Links (z. B. zu einzelnen Projekten).',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'url' => $str('Adresse der Seite (http/https)'),
                        'max_chars' => ['type' => 'integer', 'description' => 'Maximale Textlänge, Standard 20000'],
                    ],
                    'required' => ['url'],
                ],
                'annotations' => ['readOnlyHint' => true, 'openWorldHint' => true],
            ],
            [
                'name' => 'list_projects',
                'title' => 'Portfolio-Einträge auflisten',
                'description' => 'Einträge (auch Entwürfe) mit ID, Status, Datum und Veröffentlichungsstand. Optional gefiltert.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'portfolio_id' => ['type' => 'integer', 'description' => 'Nur dieses Portfolio (ID aus get_overview)'],
                        'search' => $str('Teil des Titels'),
                    ],
                ],
                'annotations' => ['readOnlyHint' => true],
            ],
            [
                'name' => 'get_project',
                'title' => 'Portfolio-Eintrag lesen',
                'description' => 'Alle Felder eines Eintrags (Entwurfsstand) inkl. Beteiligten, Bildern und Links.',
                'inputSchema' => ['type' => 'object', 'properties' => ['id' => ['type' => 'integer']], 'required' => ['id']],
                'annotations' => ['readOnlyHint' => true],
            ],
            [
                'name' => 'save_project',
                'title' => 'Portfolio-Eintrag speichern',
                'description' => 'Legt einen Portfolio-Eintrag an (ohne id; dann sind portfolio_id, title und description_html Pflicht; ohne image_url erscheint ein Platzhalterbild in den Farben des Bereichs) '
                    . 'oder ändert einen (mit id; nur übergebene Felder ändern sich). Gespeichert wird als Entwurf.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Vorhandenen Eintrag ändern'],
                        'portfolio_id' => ['type' => 'integer', 'description' => 'Portfolio (ID aus get_overview), nur beim Anlegen'],
                        'title' => $str('Titel'),
                        'subtitle' => $str('Eine Zeile für die Kachel, z. B. „Fitnessvideos für TUI“'),
                        'description_html' => $str('Beschreibung als einfaches HTML'),
                        'status' => ['type' => 'string', 'enum' => array_keys(Project::STATUSES), 'description' => 'upcoming = geplant (wechselt am Datum automatisch), ongoing = in Arbeit, completed = abgeschlossen'],
                        'featured' => $bool('Hervorheben (doppelt breite Kachel)'),
                        'start_date' => $str('Datum (Beginn), YYYY-MM-DD'),
                        'start_time' => $str('Uhrzeit (Beginn), HH:MM'),
                        'end_date' => $str('Datum (Ende), YYYY-MM-DD, nur bei mehrtägigen Projekten'),
                        'end_time' => $str('Uhrzeit (Ende), HH:MM'),
                        'date_text' => $str('Zeitraum als Text statt Datum, z. B. „Sommer 2021“'),
                        'client_role' => ['type' => 'string', 'enum' => array_keys(Project::CLIENT_ROLES), 'description' => 'client = Kunde, organizer = Veranstalter, partner = Partner'],
                        'client_name' => $str('Kunde/Veranstalter'),
                        'client_url' => $str('Website des Kunden'),
                        'location' => $str('Ort, z. B. „St. Johanneskirche, Ahrensburg“'),
                        'video_url' => $str('YouTube- oder Vimeo-Link'),
                        'image_url' => $str('Titelbild (URL)'),
                        'logo_url' => $str('Projektlogo (URL, am besten helles PNG mit transparentem Hintergrund)'),
                        'gallery_urls' => $list('Weitere Bilder (URLs), werden an die Galerie angehängt'),
                        'replace_gallery' => $bool('Galerie vorher leeren'),
                        'categories' => $list('Kategorien (Namen) – ersetzt die bisherigen, fehlende werden angelegt'),
                        'members' => $list('Mitglieder des Kollektivs (Name oder Kürzel aus get_overview) – ersetzt die bisherigen'),
                        'team_members' => $list('Teammitglieder (ID oder „Vorname Nachname“) – ersetzt die bisherigen'),
                        'partners' => [
                            'type' => 'array',
                            'description' => 'Externe Beteiligte – ersetzt die bisherigen, fehlende werden angelegt',
                            'items' => ['type' => 'object', 'properties' => ['name' => $str('Name'), 'url' => $str('Website')], 'required' => ['name']],
                        ],
                        'links' => [
                            'type' => 'array',
                            'description' => 'Links (z. B. Video, Veranstaltung) – ersetzt die bisherigen',
                            'items' => ['type' => 'object', 'properties' => ['title' => $str('Linktext'), 'url' => $str('Adresse')], 'required' => ['url']],
                        ],
                        'url_segment' => $str('URL-Teil (sonst aus dem Titel)'),
                        'publish' => $bool('Danach veröffentlichen (nur nach Rückfrage)'),
                    ],
                ],
            ],
            [
                'name' => 'save_team_member',
                'title' => 'Teammitglied speichern',
                'description' => 'Legt ein Teammitglied an (ohne id; first_name Pflicht) oder ändert es (mit id; nur übergebene Felder). Direkt gespeichert.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer'],
                        'first_name' => $str('Vorname'),
                        'last_name' => $str('Nachname'),
                        'name_visibility' => ['type' => 'string', 'enum' => array_keys(TeamMember::NAME_VISIBILITY), 'description' => 'Öffentlich: full = ganzer Name, first = nur Vorname, none = kein Name'],
                        'active_in' => ['type' => 'string', 'enum' => array_keys(TeamMember::ACTIVE_IN), 'description' => 'both = Collective und Verein'],
                        'role_collective' => $str('Rolle im Collective'),
                        'role_verein' => $str('Rolle im Verein'),
                        'companies' => $list('Firmen im Kollektiv (Name oder Kürzel) – ersetzt die bisherigen'),
                        'photo_url' => $str('Foto (URL)'),
                    ],
                ],
            ],
            [
                'name' => 'save_collective_member',
                'title' => 'Mitglied des Kollektivs speichern',
                'description' => 'Legt eine Firma/ein Mitglied des Kollektivs an (ohne id; title Pflicht) oder ändert es (mit id). Direkt gespeichert.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer'],
                        'title' => $str('Name'),
                        'url' => $str('Website'),
                        'description' => $str('Kurzbeschreibung (reiner Text)'),
                        'logo_url' => $str('Logo (URL, PNG/WebP mit transparentem Hintergrund)'),
                        'logo_white_url' => $str('Weiße Logo-Variante für Bilder (URL, optional)'),
                    ],
                ],
            ],
        ];
    }

    public function call(string $name, array $args): array
    {
        $this->warnings = [];
        $result = match ($name) {
            'get_overview' => $this->overview(),
            'read_webpage' => RemoteFetcher::readPage((string) ($args['url'] ?? ''), max(1000, min(100000, (int) ($args['max_chars'] ?? 20000)))),
            'list_projects' => $this->listProjects($args),
            'get_project' => $this->projectData($this->findProject((int) ($args['id'] ?? 0))),
            'save_project' => $this->saveProject($args),
            'save_team_member' => $this->saveTeamMember($args),
            'save_collective_member' => $this->saveCollectiveMember($args),
            default => throw new McpToolException('Unbekanntes Werkzeug: ' . $name),
        };
        if ($this->warnings) {
            $result['warnings'] = $this->warnings;
        }
        return $result;
    }

    // ---------------------------------------------------------------- Lesen

    private function overview(): array
    {
        $portfolios = [];
        foreach (ProjectsPage::get() as $page) {
            $area = $page->getArea();
            $portfolios[] = [
                'id' => $page->ID,
                'title' => $page->Title,
                'area' => $area?->Title,
                'area_theme' => $area?->Theme,
                'url' => $this->publicUrl($page->AbsoluteLink()),
                'projects' => $page->Projects()->count(),
            ];
        }

        return [
            'portfolios' => $portfolios,
            'categories' => ProjectCategory::get()->column('Title'),
            'collective_members' => array_map(fn(CollectiveMember $m) => [
                'id' => $m->ID, 'title' => $m->Title, 'slug' => $m->getSlug(), 'url' => $m->URL, 'has_logo' => $m->Logo()->exists(),
            ], CollectiveMember::get()->toArray()),
            'team_members' => array_map(fn(TeamMember $t) => $this->teamData($t), TeamMember::get()->toArray()),
            'partners' => array_map(fn(ProjectPartner $p) => ['title' => $p->Title, 'url' => $p->URL], ProjectPartner::get()->toArray()),
        ];
    }

    private function listProjects(array $args): array
    {
        $list = Project::get();
        if (!empty($args['portfolio_id'])) {
            $list = $list->filter('ParentID', (int) $args['portfolio_id']);
        }
        if (!empty($args['search'])) {
            $list = $list->filter('Title:PartialMatch', (string) $args['search']);
        }
        return ['projects' => array_map(fn(Project $p) => [
            'id' => $p->ID,
            'title' => $p->Title,
            'portfolio_id' => $p->ParentID,
            'status' => $p->getEffectiveStatus(),
            'date' => $p->getDateLabel(),
            'state' => $this->publishState($p),
        ], $list->limit(300)->toArray())];
    }

    private function projectData(Project $p): array
    {
        return [
            'id' => $p->ID,
            'portfolio_id' => $p->ParentID,
            'title' => $p->Title,
            'url_segment' => $p->URLSegment,
            'subtitle' => $p->Subtitle,
            'description_html' => $p->Description,
            'status' => $p->Status,
            'featured' => (bool) $p->Featured,
            'start_date' => $p->StartDate,
            'start_time' => $p->StartTime,
            'end_date' => $p->EndDate,
            'end_time' => $p->EndTime,
            'date_text' => $p->DateText,
            'client_role' => $p->ClientRole,
            'client_name' => $p->ClientName,
            'client_url' => $p->ClientURL,
            'location' => $p->Location,
            'video_url' => $p->VideoURL,
            'image' => $p->Image()->exists() ? $p->Image()->getAbsoluteURL() : null,
            'logo' => $p->Logo()->exists() ? $p->Logo()->getAbsoluteURL() : null,
            'gallery' => array_map(fn(Image $i) => $i->getAbsoluteURL(), $p->SortedGallery()->toArray()),
            'categories' => $p->Categories()->column('Title'),
            'members' => $p->Members()->column('Title'),
            'team_members' => array_map(fn(TeamMember $t) => $t->getTitle(), $p->TeamMembers()->toArray()),
            'partners' => array_map(fn(ProjectPartner $x) => ['name' => $x->Title, 'url' => $x->URL], $p->Partners()->toArray()),
            'links' => array_map(fn($l) => ['title' => $l->LinkText, 'url' => $l->getURL()], $p->Links()->toArray()),
            'state' => $this->publishState($p),
            'cms_url' => $this->projectCmsUrl($p),
            'public_url' => $this->publicUrl($p->AbsoluteLink()),
        ];
    }

    private function teamData(TeamMember $t): array
    {
        return [
            'id' => $t->ID,
            'name' => $t->getTitle(),
            'name_visibility' => $t->NameVisibility,
            'active_in' => $t->getActiveIn(),
            'role_collective' => $t->RoleCollective,
            'role_verein' => $t->RoleVerein,
            'companies' => $t->CollectiveMembers()->column('Title'),
            'has_photo' => $t->Photo()->exists(),
        ];
    }

    // ---------------------------------------------------------------- Portfolio

    private function saveProject(array $a): array
    {
        if (!empty($a['id'])) {
            $p = $this->findProject((int) $a['id']);
        } else {
            $holder = ProjectsPage::get()->byID((int) ($a['portfolio_id'] ?? 0));
            if (!$holder) {
                throw new McpToolException('portfolio_id fehlt oder ist ungültig – IDs stehen in get_overview.');
            }
            $title = trim((string) ($a['title'] ?? ''));
            $existing = $title ? Project::get()->filter(['ParentID' => $holder->ID, 'Title' => $title])->first() : null;
            if ($existing) {
                throw new McpToolException('„' . $title . '“ gibt es in diesem Portfolio schon (id ' . $existing->ID . '). Zum Ändern die id angeben.');
            }
            $p = Project::create();
            $p->ParentID = $holder->ID;
        }

        $fields = [
            'title' => 'Title', 'subtitle' => 'Subtitle', 'status' => 'Status', 'start_date' => 'StartDate',
            'start_time' => 'StartTime', 'end_date' => 'EndDate', 'end_time' => 'EndTime', 'date_text' => 'DateText',
            'client_role' => 'ClientRole', 'client_name' => 'ClientName', 'client_url' => 'ClientURL',
            'location' => 'Location', 'video_url' => 'VideoURL', 'url_segment' => 'URLSegment',
        ];
        foreach ($fields as $arg => $field) {
            if (array_key_exists($arg, $a)) {
                $value = is_string($a[$arg]) ? trim($a[$arg]) : $a[$arg];
                $p->$field = $value === '' ? null : $value;
            }
        }
        $this->assertEnum('status', $a, Project::STATUSES);
        $this->assertEnum('client_role', $a, Project::CLIENT_ROLES);
        foreach (['start_date', 'end_date'] as $arg) {
            if (!empty($a[$arg]) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $a[$arg])) {
                throw new McpToolException($arg . ' bitte als YYYY-MM-DD angeben.');
            }
        }
        if (array_key_exists('featured', $a)) {
            $p->Featured = (bool) $a['featured'];
        }
        if (array_key_exists('description_html', $a)) {
            $p->Description = $this->cleanHtml((string) $a['description_html']);
        }
        if (!empty($a['image_url'])) {
            $p->ImageID = $this->imageFromUrl((string) $a['image_url'], 'Portfolio', (string) $p->Title)->ID;
        }
        if (!empty($a['logo_url'])) {
            $p->LogoID = $this->imageFromUrl((string) $a['logo_url'], 'Portfolio/Logos', $p->Title . ' Logo')->ID;
        }

        $this->write($p);

        if (array_key_exists('categories', $a)) {
            $p->Categories()->setByIDList(array_map(fn($name) => $this->findOrCreate(ProjectCategory::class, (string) $name)->ID, (array) $a['categories']));
        }
        if (array_key_exists('members', $a)) {
            $holder = $p->Parent();
            if ($holder->exists() && $holder->getArea()?->Theme === 'verein') {
                $this->warnings[] = 'Mitglieder des Kollektivs gibt es nur bei Einträgen im Collective – „members“ wurde ignoriert.';
            } else {
                $p->Members()->setByIDList($this->collectiveMemberIds((array) $a['members']));
            }
        }
        if (array_key_exists('team_members', $a)) {
            $p->TeamMembers()->setByIDList($this->teamMemberIds((array) $a['team_members']));
        }
        if (array_key_exists('partners', $a)) {
            $ids = [];
            foreach ((array) $a['partners'] as $partner) {
                $partner = is_array($partner) ? $partner : ['name' => (string) $partner];
                $record = $this->findOrCreate(ProjectPartner::class, (string) ($partner['name'] ?? ''));
                if (!empty($partner['url']) && !$record->URL) {
                    $record->URL = (string) $partner['url'];
                    $record->write();
                }
                $ids[] = $record->ID;
            }
            $p->Partners()->setByIDList($ids);
        }
        if (!empty($a['replace_gallery'])) {
            $p->Gallery()->removeAll();
        }
        if (!empty($a['gallery_urls'])) {
            $sort = (int) $p->Gallery()->max('SortOrder');
            foreach ((array) $a['gallery_urls'] as $url) {
                try {
                    $image = $this->imageFromUrl((string) $url, 'Portfolio', (string) $p->Title);
                    $p->Gallery()->add($image, ['SortOrder' => ++$sort]);
                } catch (McpToolException $e) {
                    $this->warnings[] = 'Galeriebild übersprungen: ' . $e->getMessage();
                }
            }
        }
        if (array_key_exists('links', $a)) {
            foreach ($p->Links() as $old) {
                $old->delete();
            }
            foreach (array_values((array) $a['links']) as $i => $link) {
                if (empty($link['url'])) {
                    continue;
                }
                $record = ExternalLink::create();
                $record->ExternalUrl = (string) $link['url'];
                $record->LinkText = (string) ($link['title'] ?? '');
                $record->OpenInNew = true;
                $record->Sort = $i + 1;
                $record->OwnerID = $p->ID;
                $record->OwnerClass = Project::class;
                $record->OwnerRelation = 'Links';
                $record->write();
            }
        }

        // Relationen hängen nicht an der Versionierung – einmal neu schreiben, damit der Eintrag als geändert gilt
        $p->forceChange();
        $this->write($p);

        if (!empty($a['publish'])) {
            $p->publishRecursive();
        } elseif ($p->isPublished()) {
            $this->warnings[] = 'Der Eintrag ist veröffentlicht – die Änderungen sind erst nach dem Veröffentlichen sichtbar.';
        }

        return ['saved' => true] + $this->projectData($p);
    }

    private function findProject(int $id): Project
    {
        $p = Project::get()->byID($id);
        if (!$p) {
            throw new McpToolException('Kein Portfolio-Eintrag mit id ' . $id . '.');
        }
        return $p;
    }

    private function publishState(Project $p): string
    {
        return match (true) {
            !$p->isPublished() => 'draft',
            $p->stagesDiffer() => 'published_with_draft_changes',
            default => 'published',
        };
    }

    /** Links ohne „?stage=Stage“ (die Werkzeuge lesen im Entwurfsmodus) */
    private function publicUrl(string $url): string
    {
        return (string) preg_replace('/[?&]stage=Stage$/', '', $url);
    }

    private function projectCmsUrl(Project $p): string
    {
        return Director::absoluteURL('admin/portfolio/projects/EditForm/field/projects/item/' . $p->ID . '/edit');
    }

    // ---------------------------------------------------------------- Team & Kollektiv

    private function saveTeamMember(array $a): array
    {
        if (!empty($a['id'])) {
            $t = TeamMember::get()->byID((int) $a['id']) ?? throw new McpToolException('Kein Teammitglied mit id ' . $a['id'] . '.');
        } else {
            $first = trim((string) ($a['first_name'] ?? ''));
            $existing = $first ? TeamMember::get()->filter(['FirstName' => $first, 'LastName' => trim((string) ($a['last_name'] ?? ''))])->first() : null;
            if ($existing) {
                throw new McpToolException($existing->getTitle() . ' gibt es schon (id ' . $existing->ID . '). Zum Ändern die id angeben.');
            }
            $t = TeamMember::create();
        }

        foreach (['first_name' => 'FirstName', 'last_name' => 'LastName', 'role_collective' => 'RoleCollective', 'role_verein' => 'RoleVerein', 'name_visibility' => 'NameVisibility'] as $arg => $field) {
            if (array_key_exists($arg, $a)) {
                $t->$field = trim((string) $a[$arg]);
            }
        }
        $this->assertEnum('name_visibility', $a, TeamMember::NAME_VISIBILITY);
        $this->assertEnum('active_in', $a, TeamMember::ACTIVE_IN);
        if (!empty($a['active_in'])) {
            $t->setActiveIn((string) $a['active_in']);
        }
        if (!empty($a['photo_url'])) {
            $photo = $this->imageFromUrl((string) $a['photo_url'], 'Team', trim($t->FirstName . ' ' . $t->LastName));
            $photo->publishSingle(); // Teammitglieder sind nicht versioniert
            $t->PhotoID = $photo->ID;
        }
        $this->write($t);

        if (array_key_exists('companies', $a)) {
            $t->CollectiveMembers()->setByIDList($this->collectiveMemberIds((array) $a['companies']));
        }

        return ['saved' => true, 'cms_url' => Director::absoluteURL('admin/kollektiv/team/EditForm/field/team/item/' . $t->ID . '/edit')] + $this->teamData($t);
    }

    private function saveCollectiveMember(array $a): array
    {
        if (!empty($a['id'])) {
            $m = CollectiveMember::get()->byID((int) $a['id']) ?? throw new McpToolException('Kein Mitglied mit id ' . $a['id'] . '.');
        } else {
            $title = trim((string) ($a['title'] ?? ''));
            if ($title && ($existing = $this->matchCollectiveMember($title))) {
                throw new McpToolException($existing->Title . ' gibt es schon (id ' . $existing->ID . '). Zum Ändern die id angeben.');
            }
            $m = CollectiveMember::create();
        }

        foreach (['title' => 'Title', 'url' => 'URL', 'description' => 'Description'] as $arg => $field) {
            if (array_key_exists($arg, $a)) {
                $m->$field = trim((string) $a[$arg]);
            }
        }
        foreach (['logo_url' => 'LogoID', 'logo_white_url' => 'LogoWhiteID'] as $arg => $field) {
            if (!empty($a[$arg])) {
                $logo = $this->imageFromUrl((string) $a[$arg], 'Kollektiv', $m->Title . ($arg === 'logo_white_url' ? ' weiß' : ''), ['png', 'webp']);
                $logo->publishSingle();
                $m->$field = $logo->ID;
            }
        }
        if (!trim((string) $m->Title)) {
            throw new McpToolException('Bitte einen Namen (title) angeben.');
        }
        $this->write($m);

        return [
            'saved' => true,
            'id' => $m->ID,
            'title' => $m->Title,
            'slug' => $m->getSlug(),
            'url' => $m->URL,
            'has_logo' => $m->Logo()->exists(),
            'cms_url' => Director::absoluteURL('admin/kollektiv/members/EditForm/field/members/item/' . $m->ID . '/edit'),
        ];
    }

    // ---------------------------------------------------------------- Hilfen

    /** @return int[] */
    private function collectiveMemberIds(array $names): array
    {
        $ids = [];
        foreach ($names as $name) {
            $member = $this->matchCollectiveMember((string) $name);
            if ($member) {
                $ids[] = $member->ID;
            } else {
                $this->warnings[] = 'Mitglied „' . $name . '“ nicht gefunden – ggf. zuerst mit save_collective_member anlegen.';
            }
        }
        return $ids;
    }

    private function matchCollectiveMember(string $name): ?CollectiveMember
    {
        $slug = Project::slugify($name);
        foreach (CollectiveMember::get() as $member) {
            if ($member->getSlug() === $slug || is_numeric($name) && (int) $name === $member->ID) {
                return $member;
            }
        }
        return null;
    }

    /** @return int[] */
    private function teamMemberIds(array $refs): array
    {
        $ids = [];
        foreach ($refs as $ref) {
            $match = null;
            if (is_numeric($ref)) {
                $match = TeamMember::get()->byID((int) $ref);
            } else {
                $slug = Project::slugify((string) $ref);
                foreach (TeamMember::get() as $t) {
                    if (Project::slugify($t->getTitle()) === $slug) {
                        $match = $t;
                        break;
                    }
                }
            }
            if ($match) {
                $ids[] = $match->ID;
            } else {
                $this->warnings[] = 'Teammitglied „' . $ref . '“ nicht gefunden – ggf. zuerst mit save_team_member anlegen.';
            }
        }
        return $ids;
    }

    /**
     * @template T of DataObject
     * @param class-string<T> $class
     * @return T
     */
    private function findOrCreate(string $class, string $title): DataObject
    {
        $title = trim($title);
        if ($title === '') {
            throw new McpToolException('Leerer Name bei ' . $class::singleton()->i18n_singular_name() . '.');
        }
        $slug = Project::slugify($title);
        foreach ($class::get() as $record) {
            if (Project::slugify((string) $record->Title) === $slug) {
                return $record;
            }
        }
        $record = $class::create();
        $record->Title = $title;
        $this->write($record);
        $this->warnings[] = $record->i18n_singular_name() . ' „' . $title . '“ neu angelegt.';
        return $record;
    }

    private function write(DataObject $record): void
    {
        try {
            $record->write();
        } catch (ValidationException $e) {
            $messages = array_map(fn($m) => ($m['fieldName'] ? $m['fieldName'] . ': ' : '') . $m['message'], $e->getResult()->getMessages());
            throw new McpToolException('Nicht gespeichert – ' . implode(' ', $messages));
        }
    }

    private function assertEnum(string $arg, array $a, array $allowed): void
    {
        if (!empty($a[$arg]) && !array_key_exists($a[$arg], $allowed)) {
            throw new McpToolException($arg . ' muss einer dieser Werte sein: ' . implode(', ', array_keys($allowed)) . '.');
        }
    }

    private function cleanHtml(string $html): string
    {
        $html = preg_replace('#<(script|style|iframe)\b.*?</\1>#is', '', $html) ?? '';
        $html = strip_tags($html, self::ALLOWED_HTML);
        // Nur href an Links behalten (keine Styles, Klassen, Event-Handler)
        $html = preg_replace_callback('#<(\w+)(\s[^>]*)?>#', function ($m) {
            if (strtolower($m[1]) === 'a' && preg_match('#href\s*=\s*["\'](https?://[^"\']+|mailto:[^"\']+)["\']#i', $m[2] ?? '', $href)) {
                return '<a href="' . htmlspecialchars($href[1], ENT_QUOTES) . '" target="_blank" rel="noopener">';
            }
            return '<' . $m[1] . '>';
        }, $html) ?? '';
        return trim($html);
    }

    /**
     * Bild von einer Adresse laden und im Dateiordner ablegen. Dasselbe Bild (gleicher Inhalt) wird wiederverwendet.
     *
     * @param string[] $extensions erlaubte Endungen (leer = alle Bildtypen)
     */
    private function imageFromUrl(string $url, string $folder, string $title, array $extensions = []): Image
    {
        $res = RemoteFetcher::fetch($url, self::IMAGE_MAX_BYTES);
        $data = $res['body'];
        $info = @getimagesizefromstring($data);
        $ext = $info ? (self::IMAGE_TYPES[$info[2]] ?? null) : null;
        if (!$ext) {
            throw new McpToolException('Kein unterstütztes Bild (jpg, png, webp, gif): ' . $url);
        }
        if ($extensions && !in_array($ext, $extensions, true)) {
            throw new McpToolException('Hier sind nur ' . implode('/', $extensions) . ' erlaubt, das Bild ist ' . $ext . ': ' . $url);
        }

        $existing = Image::get()->filter('FileHash', sha1($data))->first();
        if ($existing) {
            return $existing;
        }

        $base = pathinfo(urldecode((string) parse_url($res['url'], PHP_URL_PATH)), PATHINFO_FILENAME);
        $base = Project::slugify($base ?: $title) ?: 'bild';
        $parent = Folder::find_or_make($folder);

        $image = Image::create();
        $image->ParentID = $parent->ID;
        $image->Title = $title ?: $base;
        $image->setFromString($data, $parent->getFilename() . substr($base, 0, 80) . '.' . $ext);
        $image->write();
        return $image;
    }
}
