<?php

namespace App\Elements;

use Override;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;

/**
 * Eine Frage + Antwort im FaqElement.
 *
 * @property int $Version
 * @property ?string $Question
 * @property ?string $Answer
 * @property int $Sort
 * @property int $ParentID
 * @method \App\Elements\FaqElement Parent()
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\Versioned
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class FaqItem extends DataObject
{
    private static $table_name = 'FaqItem';
    private static $singular_name = 'Frage';
    private static $plural_name = 'Fragen';
    private static $default_sort = 'Sort';

    private static $extensions = [
        Versioned::class,
    ];

    private static $db = [
        'Question' => 'Varchar(255)',
        'Answer' => 'HTMLText',
        'Sort' => 'Int',
    ];

    private static $has_one = [
        'Parent' => FaqElement::class,
    ];

    private static $field_labels = [
        'Question' => 'Frage',
        'Answer' => 'Antwort',
    ];

    private static $summary_fields = [
        'Question' => 'Frage',
    ];

    #[Override]
    public function getCMSFields()
    {
        $fields = parent::getCMSFields();
        $fields->removeByName(['Sort', 'ParentID']);
        return $fields;
    }

    #[Override]
    public function getTitle()
    {
        return $this->Question;
    }

    public function canView($member = null)
    {
        return $this->Parent()->canView($member);
    }

    public function canEdit($member = null)
    {
        return $this->Parent()->canEdit($member);
    }

    public function canDelete($member = null)
    {
        return $this->Parent()->canEdit($member);
    }

    public function canCreate($member = null, $context = [])
    {
        return true;
    }
}
