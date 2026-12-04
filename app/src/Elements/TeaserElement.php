<?php

namespace App\Elements;

use Override;
use SilverStripe\ORM\DataList;
use App\Elements\TeaserItem;
use DNADesign\Elemental\Models\BaseElement;

/**
 * Class \App\Elements\TeaserElement
 *
 * @property ?string $Text
 * @method \SilverStripe\ORM\DataList|\App\Elements\TeaserItem[] Teaser()
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class TeaserElement extends BaseElement
{

    private static $db = [
        "Text" => "HTMLText",
    ];

    private static $has_one = [];

    private static $has_many = [
        "Teaser" => TeaserItem::class,
    ];

    private static $owns = [];

    private static $field_labels = [
        "Text" => "Text",
    ];

    private static $table_name = 'TeaserElement';
    private static $icon = 'sp-icon-teaser-element';
    private static $inline_editable = false;

    #[Override]
    public function getType()
    {
        return "Teaser";
    }

    #[Override]
    public function getSummary(): string
    {
        return 'Element mit mehreren Spalten';
    }

    #[Override]
    public function provideBlockSchema()
    {
        $blockSchema = parent::provideBlockSchema();
        $blockSchema['content'] = $this->Text ? $this->dbObject('Text')->Plain() : "Kein Text";
        return $blockSchema;
    }

    #[Override]
    public function getCMSFields()
    {
        $fields = parent::getCMSFields();
        return $fields;
    }
}
