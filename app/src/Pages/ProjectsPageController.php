<?php

namespace App\Pages;

use App\Models\Project;
use PageController;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Model\List\ArrayList;

/**
 * Liefert die Projektseiten unter der Übersicht aus: /verein/projekte/ottos-halloweenhaus.
 *
 * Übersicht: zeigt nur die ersten Einträge (bei ?seite=3 die ersten drei Seiten, für „Zurück“ aus einem Projekt).
 * Weitere Kacheln holt js/modules/portfolio.js über /<bereich>/projekte/kacheln?start=12&kategorie=…
 * (JSON: html, total, next).
 *
 * Echte Unterseiten im Seitenbaum hätten Vorrang (ContentController prüft sie zuerst).
 *
 * @property \App\Pages\ProjectsPage $dataRecord
 * @method \App\Pages\ProjectsPage data()
 * @mixin \App\Pages\ProjectsPage
 */
class ProjectsPageController extends PageController
{
    private static $allowed_actions = [
        'show',
        'cards',
    ];

    private static $url_handlers = [
        'kacheln' => 'cards',
        '$Slug!' => 'show',
    ];

    /** Höchstens so viele Seiten rendert die Übersicht auf einmal (?seite=…) */
    private const MAX_PAGES = 10;

    /** @var array{status: string, category: string, member: string, query: string}|null */
    private ?array $filter = null;

    /** @var \App\Models\Project[]|null */
    private ?array $filtered = null;

    /**
     * Filter aus der Adresse. Status nur mit bekanntem Wert, der Rest wird beim Filtern geprüft.
     *
     * @return array{status: string, category: string, member: string, query: string}
     */
    public function currentFilter(): array
    {
        if ($this->filter === null) {
            $request = $this->getRequest();
            $filter = [];
            foreach (ProjectsPage::FILTER_PARAMS as $key => $param) {
                $value = $request->getVar($param);
                $filter[$key] = is_string($value) ? mb_substr(trim($value), 0, 100) : '';
            }
            if (!isset(Project::STATUSES[$filter['status']])) {
                $filter['status'] = '';
            }
            $this->filter = $filter;
        }
        return $this->filter;
    }

    /** @return \App\Models\Project[] */
    private function filteredProjects(): array
    {
        return $this->filtered ??= $this->data()->FilteredProjects($this->currentFilter());
    }

    /** Wie viele Einträge die Übersicht direkt rendert */
    private function initialCount(): int
    {
        $pages = min(self::MAX_PAGES, max(1, (int) $this->getRequest()->getVar('seite')));
        return $pages * $this->data()->getPageSize();
    }

    /** Erste Kacheln der Übersicht */
    public function PortfolioCards(): ArrayList
    {
        return ArrayList::create(array_slice($this->filteredProjects(), 0, $this->initialCount()));
    }

    public function PortfolioTotal(): int
    {
        return count($this->filteredProjects());
    }

    /** Start der nächsten Seite oder null, wenn alles da ist */
    public function PortfolioNext(): ?int
    {
        $count = $this->initialCount();
        return $count < $this->PortfolioTotal() ? $count : null;
    }

    /** Link „Weitere Projekte laden“ (ohne JS): gleiche Filter, eine Seite mehr */
    public function PortfolioMoreLink(): string
    {
        $params = array_filter(array_combine(ProjectsPage::FILTER_PARAMS, $this->currentFilter()), 'strlen');
        $params['seite'] = intdiv((int) $this->PortfolioNext(), $this->data()->getPageSize()) + 1;
        return $this->data()->Link() . '?' . http_build_query($params) . '#portfolio';
    }

    /** Endpunkt für das Nachladen: /<bereich>/projekte/kacheln?start=12&status=… */
    public function cards(HTTPRequest $request): HTTPResponse
    {
        $size = $this->data()->getPageSize();
        $start = max(0, (int) $request->getVar('start'));
        $projects = $this->filteredProjects();
        $total = count($projects);

        $html = '';
        foreach (array_slice($projects, $start, $size) as $project) {
            $html .= $project->renderWith('Includes/ProjectCard');
        }

        $response = HTTPResponse::create(json_encode([
            'html' => $html,
            'total' => $total,
            'next' => $start + $size < $total ? $start + $size : null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $response->addHeader('Content-Type', 'application/json; charset=utf-8');
        $response->addHeader('X-Robots-Tag', 'noindex');
        return $response;
    }

    public function show(HTTPRequest $request)
    {
        /** @var Project|null $project */
        $project = $this->data()->Projects()->find('URLSegment', $request->param('Slug'));
        if (!$project || !$project->canView()) {
            return $this->httpError(404);
        }

        $image = $project->getCoverImage();
        // Beschreibung für Suchmaschinen ($MetaTags liest sie vom Seitenobjekt – nur im Speicher, nicht gespeichert)
        $this->data()->MetaDescription = $project->Subtitle ?: $project->dbObject('Description')->Summary(30);

        return [
            'Project' => $project,
            // Seitentitel und Vorschau beim Teilen kommen vom Eintrag
            'Title' => $project->Title,
            'OgImage' => $image->exists() ? $image->Fill(1200, 630)?->AbsoluteURL : null,
            'OgURL' => $project->AbsoluteLink(),
        ];
    }
}
