<?php

namespace {

    use App\Pages\AreaPage;
    use SilverStripe\CMS\Model\SiteTree;
    use SilverStripe\Forms\DropdownField;
    use SilverStripe\Model\ArrayData;
    use SilverStripe\Model\List\ArrayList;

    /**
 * Class \Page
 *
 * @property ?string $MenuPosition
 * @property int $ElementalAreaID
 * @method \DNADesign\Elemental\Models\ElementalArea ElementalArea()
 * @mixin \DNADesign\Elemental\Extensions\ElementalPageExtension
 * @mixin \SilverStripe\Assets\AssetControlExtension
 * @mixin \SilverStripe\Assets\Shortcodes\FileLinkTracking
 * @mixin \SilverStripe\CMS\Model\SiteTreeLinkTracking
 * @mixin \SilverStripe\Versioned\RecursivePublishable
 * @mixin \SilverStripe\Versioned\VersionedStateExtension
 */
    class Page extends SiteTree
    {
        private static $table_name = 'Page';

        private static $db = [
            "MenuPosition" => "Enum('main,footer', 'main')",
        ];

        private static $has_one = [];

        private ?AreaPage $areaCache = null;
        private bool $areaResolved = false;

        #[Override]
        public function getCMSFields()
        {
            $fields = parent::getCMSFields();
            $fields->addFieldToTab("Root.Main", DropdownField::create("MenuPosition", "Menü", [
                "main" => "Hauptmenü",
                "footer" => "Footer",
            ]), "Content");
            return $fields;
        }

        /**
         * Der Bereich (Collective / Verein), zu dem diese Seite gehört – oder null (z. B. Landingpage).
         */
        public function getArea(): ?AreaPage
        {
            if (!$this->areaResolved) {
                $this->areaResolved = true;
                $page = $this;
                while ($page && $page->exists()) {
                    if ($page instanceof AreaPage) {
                        $this->areaCache = $page;
                        break;
                    }
                    $page = $page->ParentID ? $page->Parent() : null;
                }
            }
            return $this->areaCache;
        }

        /**
         * Theme-Schlüssel für <body data-theme="…">: collective, verein oder landing.
         */
        public function getSiteTheme(): string
        {
            return $this->getArea()?->Theme ?: 'landing';
        }

        /**
         * Menüpunkte des aktuellen Bereichs (Kinder der Bereichs-Startseite).
         */
        public function AreaMenu(string $position = 'main'): ArrayList
        {
            $area = $this->getArea();
            if (!$area) {
                return ArrayList::create();
            }
            // Datenschutz & Impressum hat einen festen Platz im Footer, nicht im Menü
            return ArrayList::create(
                $area->Children()
                    ->filter('MenuPosition', $position)
                    ->exclude('ClassName', \App\Pages\LegalPage::class)
                    ->toArray()
            );
        }

        /**
         * „Datenschutz & Impressum“-Seiten für den Footer: im Bereich die eigene,
         * auf der Landingpage die beider Bereiche.
         */
        public function LegalLinks(): ArrayList
        {
            $areas = ($area = $this->getArea())
                ? [$area]
                : AreaPage::get()->filter('ParentID', 0)->sort('Sort')->toArray();
            $list = ArrayList::create();
            foreach ($areas as $a) {
                if ($legal = $a->LegalPage()) {
                    $list->push(ArrayData::create([
                        'Title' => $this->getArea() ? $legal->MenuTitle : $legal->MenuTitle . ' ' . $a->getSwitchLabel(),
                        'Link' => $legal->Link(),
                    ]));
                }
            }
            return $list;
        }

        /**
         * Einträge für den Bereichs-Umschalter. Verlinkt – falls vorhanden – auf die
         * gleichnamige Seite im anderen Bereich (z. B. /collective/team → /verein/team).
         */
        public function AreaSwitch(): ArrayList
        {
            $current = $this->getArea();
            $list = ArrayList::create();

            foreach (AreaPage::get()->filter('ParentID', 0)->sort('Sort') as $area) {
                $link = $area->Link();
                if ($current && $current->ID !== $area->ID && $this->ID !== $current->ID) {
                    $equivalent = $area->Children()->find('URLSegment', $this->URLSegment);
                    if ($equivalent) {
                        $link = $equivalent->Link();
                    }
                }
                $list->push(ArrayData::create([
                    'Title' => $area->getSwitchLabel(),
                    'Theme' => $area->Theme,
                    'Link' => $link,
                    'Active' => $current && $current->ID === $area->ID,
                ]));
            }

            return $list;
        }
    }
}
