<?php

namespace App\Admin;

use App\Models\ProjectCategory;
use App\Models\ProjectPartner;
use SilverStripe\Admin\ModelAdmin;

/**
 * Stammdaten fürs Portfolio: Kategorien (Filter in der Übersicht) und Beteiligte.
 *
 * Die Einträge selbst werden auf der jeweiligen Portfolio-Seite gepflegt (Tab „Portfolio“).
 *
 */
class PortfolioAdmin extends ModelAdmin
{
    private static $url_segment = 'portfolio';
    private static $menu_title = 'Portfolio';
    private static $menu_icon_class = 'font-icon-p-gallery';
    private static $menu_priority = 5;

    private static $managed_models = [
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
}
