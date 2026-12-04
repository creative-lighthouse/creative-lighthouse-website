<?php

namespace App\Admin;

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectPartner;
use Override;
use SilverStripe\Admin\ModelAdmin;
use SilverStripe\Forms\GridField\GridFieldConfig;
use SilverStripe\Forms\GridField\GridFieldDataColumns;

/**
 * Portfolio im CMS: alle Einträge beider Bereiche, dazu Kategorien (Filter in der Übersicht) und Beteiligte.
 *
 * Jeder Eintrag gehört über das Feld „Bereich“ zu einer Portfolio-Seite (App\\Pages\\ProjectsPage), die ihn anzeigt.
 */
class PortfolioAdmin extends ModelAdmin
{
    private static $url_segment = 'portfolio';
    private static $menu_title = 'Portfolio';
    private static $menu_icon_class = 'font-icon-p-gallery';
    private static $menu_priority = 5;

    private static $managed_models = [
        'projects' => [
            'dataClass' => Project::class,
            'title' => 'Einträge',
        ],
        'categories' => [
            'dataClass' => ProjectCategory::class,
            'title' => 'Kategorien',
        ],
        'partners' => [
            'dataClass' => ProjectPartner::class,
            'title' => 'Beteiligte',
        ],
    ];

    public $showImportForm = false;

    #[Override]
    protected function getGridFieldConfig(): GridFieldConfig
    {
        $config = parent::getGridFieldConfig();
        // Bei den Einträgen zusätzlich zeigen, zu welchem Bereich sie gehören
        if ($this->modelClass === Project::class) {
            $columns = $config->getComponentByType(GridFieldDataColumns::class);
            $fields = Project::singleton()->summaryFields();
            $columns->setDisplayFields(array_slice($fields, 0, 2, true) + ['AreaLabel' => 'Bereich'] + array_slice($fields, 2, null, true));
        }
        return $config;
    }
}
