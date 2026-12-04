<?php

namespace App\Models;

use Override;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;

/**
 * Kategorie für Portfolio-Einträge (z. B. Musikvideo, Konzertaufnahme, Veranstaltung).
 *
 * Wird in beiden Bereichen genutzt – im Filter erscheinen nur Kategorien, die dort vorkommen.
 *
 * @property ?string $Title
 * @property ?string $Slug
 * @method \SilverStripe\ORM\ManyManyList|\App\Models\Project[] Projects()
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class ProjectCategory extends DataObject
{
    private static $table_name = 'ProjectCategory';
    private static $singular_name = 'Kategorie';
    private static $plural_name = 'Kategorien';
    private static $default_sort = 'Title ASC';

    private static $db = [
        'Title' => 'Varchar(100)',
        'Slug' => 'Varchar(100)',
    ];

    private static $belongs_many_many = [
        'Projects' => Project::class,
    ];

    private static $indexes = [
        'Slug' => true,
    ];

    private static $summary_fields = [
        'Title' => 'Kategorie',
        'Projects.Count' => 'Einträge',
    ];

    #[Override]
    public function getCMSFields()
    {
        $fields = parent::getCMSFields();
        $fields->removeByName(['Slug', 'Projects']);
        $fields->dataFieldByName('Title')?->setTitle('Name');
        return $fields;
    }

    #[Override]
    protected function onBeforeWrite()
    {
        parent::onBeforeWrite();
        $this->Slug = Project::slugify((string) $this->Title) ?: 'kategorie-' . $this->ID;
    }

    #[Override]
    public function validate(): \SilverStripe\Core\Validation\ValidationResult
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
