<?php

namespace App\Elements;

use Override;
use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\Assets\Image;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\LinkField\Form\LinkField;
use SilverStripe\LinkField\Models\Link;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Großer Einstiegsbereich mit Parallax-Hintergrund, animierter Überschrift und Partikeln.
 *
 * @property ?string $Kicker
 * @property ?string $Subline
 * @property ?string $Height
 * @property ?string $Background
 * @property int $ImageID
 * @property int $ButtonID
 * @method \SilverStripe\Assets\Image Image()
 * @method \SilverStripe\LinkField\Models\Link Button()
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
class HeroElement extends BaseElement
{
    private static $table_name = 'HeroElement';
    private static $icon = 'sp-icon-hero-element';
    private static $singular_name = 'Hero';
    private static $plural_name = 'Heros';
    private static $inline_editable = false;

    private static $db = [
        'Kicker' => 'Varchar(100)',
        'Subline' => 'Text',
        'Height' => "Enum('full,large,medium', 'large')",
        'Background' => "Enum('mesh,scene', 'mesh')",
    ];

    private static $has_one = [
        'Image' => Image::class,
        'Button' => Link::class,
    ];

    private static $owns = [
        'Image',
        'Button',
    ];

    private static $defaults = [
        'ShowTitle' => true,
        'ShowParticles' => true,
        'SectionStyle' => 'brand',
        'Animation' => 'none',
    ];

    private static $field_labels = [
        'Title' => 'Überschrift',
        'Image' => 'Hintergrundbild',
        'Button' => 'Button',
    ];

    #[Override]
    public function getType()
    {
        return 'Hero';
    }

    #[Override]
    public function getSummary(): string
    {
        return (string) ($this->Subline ?: $this->Title);
    }

    #[Override]
    public function getCMSFields()
    {
        $fields = parent::getCMSFields();

        $fields->removeByName(['ButtonID', 'Animation']);
        $fields->dataFieldByName('Title')
            ?->setDescription('Ein "|" erzeugt einen Zeilenumbruch.');

        $fields->addFieldsToTab('Root.Main', [
            TextField::create('Kicker', 'Dachzeile'),
            TextareaField::create('Subline', 'Unterzeile')->setRows(3),
            DropdownField::create('Height', 'Höhe', [
                'full' => 'Ganzer Bildschirm',
                'large' => 'Groß',
                'medium' => 'Mittel',
            ]),
            DropdownField::create('Background', 'Hintergrund', [
                'scene' => 'Leuchtturm-Szene (animiert)',
                'mesh' => 'Farbverlauf des Bereichs',
            ])->setDescription('Die Leuchtturm-Szene färbt ihre Lichtkegel automatisch in der Bereichsfarbe.'),
            LinkField::create('Button', 'Button'),
        ]);

        return $fields;
    }

    /**
     * Überschrift in Zeilen zerlegt (für die Wort-für-Wort-Animation).
     */
    public function TitleLines(): ArrayList
    {
        $lines = ArrayList::create();
        foreach (explode('|', (string) $this->Title) as $line) {
            $words = ArrayList::create();
            foreach (preg_split('/\s+/', trim($line), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $words->push(ArrayData::create(['Word' => $word]));
            }
            $lines->push(ArrayData::create(['Words' => $words]));
        }
        return $lines;
    }
}
