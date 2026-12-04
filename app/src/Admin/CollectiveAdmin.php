<?php

namespace App\Admin;

use App\Models\CollectiveMember;
use App\Models\TeamMember;
use Override;
use SilverStripe\Admin\ModelAdmin;
use SilverStripe\Forms\GridField\GridFieldConfig;
use Symbiote\GridFieldExtensions\GridFieldOrderableRows;

/**
 * Mitglieder des Kollektivs (Firmen mit Logo) und Teammitglieder (Personen).
 *
 * Beide lassen sich per Drag & Drop sortieren.
 *
 */
class CollectiveAdmin extends ModelAdmin
{
    private static $url_segment = 'kollektiv';
    private static $menu_title = 'Kollektiv & Team';
    private static $menu_icon_class = 'font-icon-torsos-all';
    private static $menu_priority = 4;

    private static $managed_models = [
        'members' => [
            'dataClass' => CollectiveMember::class,
            'title' => 'Mitglieder des Kollektivs',
        ],
        'team' => [
            'dataClass' => TeamMember::class,
            'title' => 'Teammitglieder',
        ],
    ];

    public $showImportForm = false;

    #[Override]
    protected function getGridFieldConfig(): GridFieldConfig
    {
        $config = parent::getGridFieldConfig();
        $config->addComponent(GridFieldOrderableRows::create('Sort'));
        return $config;
    }
}
