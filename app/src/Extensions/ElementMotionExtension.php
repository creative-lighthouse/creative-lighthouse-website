<?php

namespace App\Extensions;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;

/**
 * Gibt jedem Elemental-Block redaktionell steuerbare Animationen und Hintergründe.
 *
 * Die Werte landen als data-Attribute/Klassen im ElementHolder und werden vom
 * Frontend (app/client/src/js) ausgewertet.
 *
 * @property \DNADesign\Elemental\Models\BaseElement|\App\Extensions\ElementMotionExtension $owner
 * @property ?string $Animation
 * @property ?string $SectionStyle
 * @property bool $ShowParticles
 * @property bool $ShowMotif
 */
class ElementMotionExtension extends Extension
{
    public const ANIMATIONS = [
        'fade-up' => 'Von unten einblenden',
        'fade-in' => 'Einblenden',
        'zoom' => 'Heranzoomen',
        'slide-left' => 'Von links hereinschieben',
        'slide-right' => 'Von rechts hereinschieben',
        'none' => 'Keine Animation',
    ];

    public const STYLES = [
        'default' => 'Standard (hell)',
        'soft' => 'Getönt',
        'dark' => 'Dunkel',
        'brand' => 'Farbverlauf des Bereichs',
    ];

    private static $db = [
        'Animation' => "Enum('fade-up,fade-in,zoom,slide-left,slide-right,none', 'fade-up')",
        'SectionStyle' => "Enum('default,soft,dark,brand', 'default')",
        'ShowParticles' => 'Boolean',
        'ShowMotif' => 'Boolean',
    ];

    private static $defaults = [
        'Animation' => 'fade-up',
        'SectionStyle' => 'default',
    ];

    protected function updateCMSFields(FieldList $fields): void
    {
        $fields->removeByName(['Animation', 'SectionStyle', 'ShowParticles', 'ShowMotif']);

        $fields->addFieldsToTab('Root.Gestaltung', [
            DropdownField::create('SectionStyle', 'Hintergrund', self::STYLES),
            DropdownField::create('Animation', 'Animation beim Hereinscrollen', self::ANIMATIONS),
            CheckboxField::create('ShowParticles', 'Leuchtende Partikel im Hintergrund'),
            CheckboxField::create('ShowMotif', 'Designelement anzeigen')
                ->setDescription('Strahlen (Collective) bzw. Kreise (Verein) aus dem Logo, dezent animiert.'),
        ]);
    }
}
