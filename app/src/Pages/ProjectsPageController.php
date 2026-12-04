<?php

namespace App\Pages;

use App\Models\Project;
use PageController;
use SilverStripe\Control\HTTPRequest;

/**
 * Liefert die Projektseiten unter der Übersicht aus: /verein/projekte/ottos-halloweenhaus.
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
    ];

    private static $url_handlers = [
        '$Slug!' => 'show',
    ];

    public function show(HTTPRequest $request)
    {
        /** @var Project|null $project */
        $project = $this->data()->Projects()->find('URLSegment', $request->param('Slug'));
        if (!$project || !$project->canView()) {
            return $this->httpError(404);
        }

        $image = $project->Image();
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
