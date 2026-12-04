<?php

namespace App\Tasks;

use App\Elements\FaqElement;
use App\Elements\FaqItem;
use App\Elements\HeroElement;
use App\Elements\TeaserElement;
use App\Elements\TeaserItem;
use App\Elements\TextElement;
use App\Elements\TextImageElement;
use App\Pages\AreaPage;
use App\Pages\LandingPage;
use App\Pages\LegalPage;
use DNADesign\Elemental\Models\BaseElement;
use DNADesign\Elemental\Models\ElementalArea;
use Page;
use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Legt die Grundstruktur an: Landingpage + Bereiche "Collective" und "Verein"
 * mit Unterseiten und Beispiel-Blöcken. Läuft nur, wenn noch kein Bereich existiert.
 *
 * Aufruf: ddev exec sake tasks:setup-areas
 *         ddev exec sake tasks:setup-areas --reset   (löscht vorhandene Bereiche vorher – nur für die Entwicklung!)
 */
class SetupAreasTask extends BuildTask
{
    protected static string $commandName = 'setup-areas';
    protected string $title = 'Creative Lighthouse: Grundstruktur anlegen';
    protected static string $description = 'Erstellt Landingpage, Collective- und Vereinsbereich mit Beispielinhalten.';

    private const AREAS = [
        'collective' => [
            'Title' => 'Creative Lighthouse Collective',
            'MenuTitle' => 'Collective',
            'URLSegment' => 'collective',
            'ShortName' => 'Collective',
            'PortalText' => 'Kreative Köpfe, gemeinsame Projekte: Design, Code, Film und Sound aus einer Hand.',
            'HeroKicker' => 'Creative Lighthouse Collective',
            'HeroTitle' => 'Ideen, die|weit leuchten.',
            'HeroSubline' => 'Wir sind ein Kollektiv aus Gestalter:innen, Entwickler:innen und Storyteller:innen – und machen aus Visionen sichtbare Projekte.',
        ],
        'verein' => [
            'Title' => 'Creative Lighthouse e.V.',
            'MenuTitle' => 'Verein',
            'URLSegment' => 'verein',
            'ShortName' => 'Verein',
            'PortalText' => 'Fürs Gemeinwohl, offen, neugierig: Wir fördern kreative Bildung und bringen Menschen zusammen.',
            'HeroKicker' => 'Creative Lighthouse e.V.',
            'HeroTitle' => 'Ein Ort, der|Orientierung gibt.',
            'HeroSubline' => 'Ohne Gewinnabsicht und für das Gemeinwohl schaffen wir Räume für kreative Bildung, Austausch und Gemeinschaft.',
        ],
    ];

    public function getOptions(): array
    {
        return [
            new InputOption('reset', null, InputOption::VALUE_NONE, 'Vorhandene Bereiche inkl. Unterseiten archivieren und neu anlegen'),
        ];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        if ($input->getOption('reset')) {
            $this->reset($output);
        }

        if (AreaPage::get()->exists()) {
            $output->writeln('Es existieren bereits Bereiche – überspringe Grundstruktur.');
        } else {
            $this->setupLanding($output);
            $sort = 2;
            foreach (self::AREAS as $theme => $data) {
                $this->setupArea($theme, $data, $sort++, $output);
            }
        }

        $this->ensureLandingFaq($output);
        $this->ensureLegalPages($output);

        return Command::SUCCESS;
    }

    private function reset(PolyOutput $output): void
    {
        foreach (AreaPage::get() as $area) {
            foreach ($area->AllChildren() as $child) {
                $child->doArchive();
            }
            $area->doArchive();
        }
        // Verwaiste Blöcke aus früheren Läufen entfernen
        foreach (BaseElement::get()->filter('ParentID', 0) as $element) {
            $element->doArchive();
        }
        $output->writeln('Vorhandene Bereiche archiviert.');
    }

    private function setupLanding(PolyOutput $output): void
    {
        $home = Page::get()->filter(['URLSegment' => 'home', 'ParentID' => 0])->first();
        if ($home && !$home instanceof LandingPage) {
            $home = $home->newClassInstance(LandingPage::class);
        }
        $home ??= LandingPage::create(['URLSegment' => 'home']);

        $home->update([
            'Title' => 'Creative Lighthouse',
            'MenuTitle' => 'Start',
            'Sort' => 1,
            'Kicker' => 'Willkommen beim Creative Lighthouse',
            'Headline' => 'Zwei Wege.|Ein Leuchtturm.',
            'Intro' => 'Ob du mit uns ein Projekt umsetzen oder Teil unserer Gemeinschaft werden möchtest – wähle deinen Bereich.',
        ]);
        $home->write();
        $home->publishRecursive();
        $output->writeln('Landingpage angelegt.');
    }

    private const FAQ = [
        'Was ist der Unterschied zwischen Collective und Verein?' => '<p>Das <strong>Collective</strong> setzt als Team aus Kreativen Projekte für und mit Auftraggeber:innen um. Der <strong>Verein</strong> handelt ohne Gewinnabsicht für das Gemeinwohl und fördert kreative Bildung, Austausch und Gemeinschaft.</p>',
        'Kann ich bei beiden mitmachen?' => '<p>Na klar! Viele von uns sind in beiden Bereichen aktiv. Schau dich einfach um und melde dich bei uns.</p>',
        'Wie werde ich Mitglied im Verein?' => '<p>Platzhalter – hier könnte z. B. ein Link zum Mitgliedsantrag stehen.</p>',
        'Wie kann ich ein Projekt mit dem Collective anfragen?' => '<p>Platzhalter – hier könnten Kontaktmöglichkeiten oder ein Formular verlinkt werden.</p>',
    ];

    private function ensureLandingFaq(PolyOutput $output): void
    {
        $landing = LandingPage::get()->first();
        if (!$landing) {
            return;
        }
        $area = $landing->ElementalArea();
        if ($area->exists() && $area->Elements()->filter('ClassName', FaqElement::class)->exists()) {
            $output->writeln('FAQ auf der Landingpage existiert bereits.');
            return;
        }

        $faq = FaqElement::create([
            'Title' => 'Häufige Fragen',
            'ShowTitle' => true,
            'Intro' => '<p>Noch unsicher, wo du richtig bist? Hier findest du die wichtigsten Antworten.</p>',
            'SectionStyle' => 'soft',
        ]);
        $this->addElement($landing, $faq);

        $sort = 1;
        foreach (self::FAQ as $question => $answer) {
            FaqItem::create([
                'Question' => $question,
                'Answer' => $answer,
                'Sort' => $sort++,
                'ParentID' => $faq->ID,
            ])->write();
        }

        $landing->publishRecursive();
        $output->writeln('FAQ auf der Landingpage angelegt.');
    }

    /**
     * Pro Bereich eine Seite „Datenschutz & Impressum“ (Impressum oben, Datenschutz darunter).
     * Inhalte sind Platzhalter – die echten Angaben kommen aus dem CMS.
     */
    private function ensureLegalPages(PolyOutput $output): void
    {
        foreach (AreaPage::get()->filter('ParentID', 0) as $area) {
            if (!$area->LegalName) {
                $area->LegalName = $area->Title;
                $area->write();
                $area->publishSingle();
            }
            if ($area->LegalPage()) {
                continue;
            }
            $legal = LegalPage::create([
                'Title' => 'Datenschutz & Impressum',
                'MenuTitle' => 'Datenschutz & Impressum',
                'URLSegment' => 'datenschutz-impressum',
                'ParentID' => $area->ID,
                'Sort' => 99,
                'Privacy' => '<p><strong>Platzhalter:</strong> Hier kommt die Datenschutzerklärung für diesen Bereich hin. '
                    . 'Sie muss zu den tatsächlich eingesetzten Diensten passen (Hosting, Formulare, eingebundene Inhalte usw.).</p>',
            ]);
            $legal->write();
            $legal->publishRecursive();
            $output->writeln("„Datenschutz & Impressum“ für {$area->MenuTitle} angelegt.");
        }
    }

    private function setupArea(string $theme, array $data, int $sort, PolyOutput $output): void
    {
        $area = AreaPage::create([
            'Title' => $data['Title'],
            'MenuTitle' => $data['MenuTitle'],
            'URLSegment' => $data['URLSegment'],
            'Theme' => $theme,
            'ShortName' => $data['ShortName'],
            'PortalText' => $data['PortalText'],
            'Sort' => $sort,
            'ShowInMenus' => false,
        ]);
        $area->write();

        $this->addElement($area, HeroElement::create([
            'Title' => $data['HeroTitle'],
            'Kicker' => $data['HeroKicker'],
            'Subline' => $data['HeroSubline'],
            'Height' => 'full',
            'Background' => 'scene',
            'SectionStyle' => 'default',
            'ShowParticles' => false,
        ]));
        $this->addElement($area, TextElement::create([
            'Title' => 'Wer wir sind',
            'ShowTitle' => true,
            'Text' => '<p>Dieser Text ist ein Platzhalter. Jeder Block kann im CMS unter <strong>„Gestaltung“</strong> einen Hintergrund, eine Einblend-Animation, Partikel und das Designelement bekommen.</p>',
            'Animation' => 'fade-up',
        ]));
        $teaser = TeaserElement::create([
            'Title' => 'Was wir machen',
            'ShowTitle' => true,
            'SectionStyle' => 'soft',
        ]);
        $this->addElement($area, $teaser);
        foreach (['Projekte', 'Workshops', 'Community'] as $i => $title) {
            TeaserItem::create([
                'Title' => $title,
                'Content' => '<p>Kurzbeschreibung – wird im CMS gepflegt.</p>',
                'ParentID' => $teaser->ID,
            ])->write();
        }
        $this->addElement($area, TextImageElement::create([
            'Title' => 'Mitmachen',
            'ShowTitle' => true,
            'Text' => '<p>Text-Bild-Blöcke bekommen automatisch einen dezenten Parallax-Effekt auf dem Bild.</p>',
            'SectionStyle' => 'dark',
            'ShowParticles' => true,
            'Animation' => 'slide-left',
        ]));
        $area->publishRecursive();

        foreach (['Projekte' => 'projekte', 'Team' => 'team', 'Über uns' => 'ueber-uns'] as $title => $segment) {
            $child = Page::create([
                'Title' => $title,
                'URLSegment' => $segment,
                'ParentID' => $area->ID,
                'MenuPosition' => 'main',
            ]);
            $child->write();
            $this->addElement($child, HeroElement::create([
                'Title' => $title,
                'Kicker' => $data['MenuTitle'],
                'Height' => 'medium',
            ]));
            $child->publishRecursive();
        }

        $output->writeln("Bereich „{$data['MenuTitle']}“ angelegt.");
    }

    private function addElement(Page $page, BaseElement $element): void
    {
        $area = $page->ElementalArea();
        if (!$area->exists()) {
            $area = ElementalArea::create(['OwnerClassName' => $page->ClassName]);
            $area->write();
            $page->ElementalAreaID = $area->ID;
            $page->write();
        }
        $element->ParentID = $area->ID;
        $element->write();
    }
}
