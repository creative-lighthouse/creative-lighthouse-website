<?php

namespace App\Elements;

use Override;
use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig_RecordEditor;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use Symbiote\GridFieldExtensions\GridFieldOrderableRows;

/**
 * Häufige Fragen als animiertes Akkordeon.
 *
 * @property ?string $Intro
 * @method \SilverStripe\ORM\DataList|\App\Elements\FaqItem[] Items()
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class FaqElement extends BaseElement
{
    private static $table_name = 'FaqElement';
    private static $icon = 'sp-icon-qa-element';
    private static $singular_name = 'FAQ';
    private static $plural_name = 'FAQs';
    private static $inline_editable = false;

    private static $db = [
        'Intro' => 'HTMLText',
    ];

    private static $has_many = [
        'Items' => FaqItem::class,
    ];

    private static $owns = [
        'Items',
    ];

    private static $cascade_deletes = [
        'Items',
    ];

    private static $cascade_duplicates = [
        'Items',
    ];

    private static $defaults = [
        'ShowTitle' => true,
        'SectionStyle' => 'soft',
        'Animation' => 'fade-up',
    ];

    #[Override]
    public function getType()
    {
        return 'FAQ';
    }

    #[Override]
    public function getSummary(): string
    {
        $count = $this->Items()->count();
        return $count === 1 ? '1 Frage' : "{$count} Fragen";
    }

    #[Override]
    public function getCMSFields()
    {
        $fields = parent::getCMSFields();
        $fields->removeByName('Items');

        $fields->addFieldToTab(
            'Root.Main',
            HTMLEditorField::create('Intro', 'Einleitung')->setRows(4)
        );

        if ($this->isInDB()) {
            $config = GridFieldConfig_RecordEditor::create();
            $config->addComponent(GridFieldOrderableRows::create('Sort'));
            $fields->addFieldToTab(
                'Root.Main',
                GridField::create('Items', 'Fragen', $this->Items(), $config)
            );
        }

        return $fields;
    }
}
