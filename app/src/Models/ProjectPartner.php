<?php

namespace App\Models;

use Override;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;

/**
 * Beteiligte an einem Portfolio-Eintrag: Kolleg:innen, Partnerfirmen, Dienstleister
 * (bei MuchowMedia „Kollegen“). Kunde bzw. Veranstalter steht direkt am Eintrag.
 *
 * @property ?string $Title
 * @property ?string $URL
 * @method \SilverStripe\ORM\ManyManyList|\App\Models\Project[] Projects()
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class ProjectPartner extends DataObject
{
    private static $table_name = 'ProjectPartner';
    private static $singular_name = 'Beteiligte:r';
    private static $plural_name = 'Beteiligte';
    private static $default_sort = 'Title ASC';

    private static $db = [
        'Title' => 'Varchar(150)',
        'URL' => 'Varchar(255)',
    ];

    private static $belongs_many_many = [
        'Projects' => Project::class,
    ];

    private static $summary_fields = [
        'Title' => 'Name',
        'URL' => 'Website',
        'Projects.Count' => 'Einträge',
    ];

    #[Override]
    public function getCMSFields()
    {
        $fields = parent::getCMSFields();
        $fields->removeByName('Projects');
        $fields->dataFieldByName('Title')?->setTitle('Name (Person oder Firma)');
        $fields->dataFieldByName('URL')?->setTitle('Website (optional)')->setAttribute('placeholder', 'https://…');
        return $fields;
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
