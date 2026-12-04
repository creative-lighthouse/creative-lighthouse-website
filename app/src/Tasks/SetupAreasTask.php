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
use App\Models\CollectiveMember;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Pages\LegalPage;
use App\Pages\ProjectsPage;
use SilverStripe\Assets\Image;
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
 *         ddev exec sake tasks:setup-areas --demo-projects   (Beispiel-Einträge fürs Portfolio, nur wenn es noch keine gibt)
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
            new InputOption('demo-projects', null, InputOption::VALUE_NONE, 'Beispiel-Einträge mit Platzhalterbildern im Portfolio anlegen'),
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
        $this->ensurePortfolioPages($output);
        if ($input->getOption('demo-projects')) {
            $this->seedDemoProjects($output);
        }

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

    /**
     * „Projekte“ jedes Bereichs als Portfolio-Seite (ältere Installationen hatten dort eine normale Seite).
     */
    private function ensurePortfolioPages(PolyOutput $output): void
    {
        foreach (AreaPage::get()->filter('ParentID', 0) as $area) {
            $page = Page::get()->filter(['ParentID' => $area->ID, 'URLSegment' => 'projekte'])->first();
            if (!$page || $page instanceof ProjectsPage) {
                continue;
            }
            $page = $page->newClassInstance(ProjectsPage::class);
            $page->write();
            $page->publishRecursive();
            $output->writeln("„Projekte“ in {$area->MenuTitle} ist jetzt eine Portfolio-Seite.");
        }
    }

    private const DEMO_CATEGORIES = [
        'Konzertaufnahme', 'Musikvideo', 'Werbung', 'Lehrvideos', 'Licht & Ton', 'Veranstaltung', 'Software', 'Workshop',
    ];

    private const DEMO_MEMBERS = [
        'MuchowMedia' => 'https://www.muchowmedia.de/',
        'Music and Light Ahrensburg' => 'https://musicandlight-ahrensburg.de/',
        'LoopingFoxCreations' => '',
    ];

    /**
     * Beispiel-Einträge (Titel und Eckdaten angelehnt an MuchowMedia / Music and Light Ahrensburg,
     * Texte und Bilder sind Platzhalter). Seitenverhältnis der Bilder [Breite, Höhe] variiert für die Masonry.
     */
    private const DEMO_PROJECTS = [
        'verein' => [
            ['Title' => 'Ottos Halloweenhaus 2026', 'Subtitle' => 'Gruselspaß für die ganze Nachbarschaft', 'Status' => 'upcoming',
                'StartDate' => '2026-10-30', 'StartTime' => '17:00', 'EndDate' => '2026-10-31', 'EndTime' => '21:00',
                'ClientRole' => 'organizer', 'ClientName' => 'Creative Lighthouse e.V.', 'Location' => 'Schmalenbeck',
                'Featured' => true, 'cats' => ['Veranstaltung', 'Licht & Ton'], 'ratio' => [16, 10], 'gallery' => 5],
            ['Title' => 'ToTeam', 'Subtitle' => 'Software für die Vereinsverwaltung', 'Status' => 'ongoing',
                'ClientRole' => 'partner', 'ClientName' => 'Vereine aus der Region', 'cats' => ['Software'], 'ratio' => [4, 5]],
            ['Title' => 'Workshop: Licht & Bühne für Einsteiger', 'Subtitle' => 'Ein Tag hinter den Kulissen', 'Status' => 'upcoming',
                'StartDate' => '2027-02-20', 'StartTime' => '10:00', 'EndTime' => '16:00',
                'ClientRole' => 'organizer', 'ClientName' => 'Creative Lighthouse e.V.', 'Location' => 'Ahrensburg',
                'cats' => ['Workshop'], 'ratio' => [1, 1]],
            ['Title' => 'Sommerfest am Leuchtturm', 'Status' => 'upcoming', 'StartDate' => '2027-06-19', 'StartTime' => '14:00',
                'ClientRole' => 'organizer', 'ClientName' => 'Creative Lighthouse e.V.', 'Location' => 'Ahrensburg',
                'cats' => ['Veranstaltung'], 'ratio' => [3, 2]],
            ['Title' => 'Fotowalk durch Ahrensburg', 'Subtitle' => 'Mit der Kamera die Stadt neu entdecken', 'Status' => 'completed',
                'StartDate' => '2025-09-13', 'Location' => 'Ahrensburg', 'cats' => ['Workshop'], 'ratio' => [3, 4], 'gallery' => 3],
        ],
        'collective' => [
            ['Title' => 'be BLUEf!t', 'Subtitle' => 'Fitnessvideos für TUI', 'Status' => 'completed',
                'StartDate' => '2023-02-20', 'EndDate' => '2023-02-26', 'DateText' => 'Dreh im Februar 2023, Veröffentlichung 2024',
                'ClientName' => 'TUI', 'Location' => 'TUI BLUE Nam Hoi An, Vietnam', 'Featured' => true,
                'cats' => ['Lehrvideos', 'Werbung'], 'members' => ['MuchowMedia'], 'ratio' => [16, 9], 'gallery' => 4],
            ['Title' => 'Mozart Requiem – 14. Benefizkonzert des Lions Club Ahrensburg', 'Status' => 'completed',
                'StartDate' => '2021-11-16', 'ClientName' => 'Jugend-Sinfonieorchester Ahrensburg',
                'Location' => 'Auferstehungskirche Großhansdorf-Schmalenbeck', 'VideoURL' => 'https://youtu.be/_JpVNiv0_fc',
                'cats' => ['Konzertaufnahme'], 'members' => ['MuchowMedia'], 'ratio' => [4, 3]],
            ['Title' => 'Stuck in Trap EP Trailer', 'Subtitle' => 'Ein Trailer für ein Rap-Album', 'Status' => 'completed',
                'StartDate' => '2021-08-20', 'DateText' => 'Sommer 2021', 'ClientName' => 'SAVA', 'Location' => 'Hamburg',
                'VideoURL' => 'https://youtu.be/_DOhs4wzG3U', 'cats' => ['Musikvideo', 'Werbung'], 'members' => ['MuchowMedia'],
                'ratio' => [4, 5], 'gallery' => 6],
            ['Title' => '12. Ahrensburger Churchnight „Mensch“', 'Status' => 'completed',
                'StartDate' => '2025-04-12', 'StartTime' => '18:00', 'ClientRole' => 'organizer', 'ClientName' => 'EVJ Ahrensburg',
                'ClientURL' => 'https://evj-ahrensburg.de/', 'Location' => 'St. Johanneskirche, Ahrensburg',
                'cats' => ['Licht & Ton', 'Veranstaltung'], 'members' => ['Music and Light Ahrensburg'], 'ratio' => [3, 4], 'gallery' => 4],
            ['Title' => 'Tanzaufführung „Von der Provence in die Pariser Oper“', 'Subtitle' => 'Über 100 Tänzerinnen und Tänzer auf der Bühne',
                'Status' => 'completed', 'StartDate' => '2025-04-26', 'StartTime' => '16:00', 'EndDate' => '2025-04-27', 'EndTime' => '18:00',
                'ClientRole' => 'organizer', 'ClientName' => 'Tabaja School of Dancing', 'ClientURL' => 'https://www.tabaja.de/',
                'Location' => 'Alfred-Rust-Saal, Ahrensburg', 'cats' => ['Licht & Ton'],
                'members' => ['Music and Light Ahrensburg', 'MuchowMedia'], 'ratio' => [1, 1]],
            ['Title' => 'Betriebsfeier', 'Status' => 'completed', 'StartDate' => '2025-01-10', 'StartTime' => '20:00',
                'ClientRole' => 'organizer', 'ClientName' => 'Privat', 'Location' => 'Ahrensburg',
                'cats' => ['Licht & Ton'], 'members' => ['Music and Light Ahrensburg'], 'ratio' => [3, 2]],
            ['Title' => 'Frühjahrskonzert 2027', 'Subtitle' => 'Konzertmitschnitt in Bild und Ton', 'Status' => 'upcoming',
                'StartDate' => '2027-03-21', 'StartTime' => '17:00', 'Location' => 'Ahrensburg',
                'cats' => ['Konzertaufnahme'], 'members' => ['MuchowMedia', 'Music and Light Ahrensburg'], 'ratio' => [16, 10]],
        ],
    ];

    private function seedDemoProjects(PolyOutput $output): void
    {
        $categories = [];
        foreach (self::DEMO_CATEGORIES as $title) {
            $category = ProjectCategory::get()->find('Title', $title) ?? ProjectCategory::create(['Title' => $title]);
            $category->write();
            $categories[$title] = $category->ID;
        }

        $members = [];
        $sort = 1;
        foreach (self::DEMO_MEMBERS as $title => $url) {
            $member = CollectiveMember::get()->find('Title', $title)
                ?? CollectiveMember::create(['Title' => $title, 'URL' => $url, 'Sort' => $sort]);
            $sort++;
            $member->write();
            $member->publishRecursive();
            $members[$title] = $member->ID;
        }

        foreach (AreaPage::get()->filter('ParentID', 0) as $area) {
            $holder = ProjectsPage::get()->filter('ParentID', $area->ID)->first();
            if (!$holder || $holder->Projects()->exists()) {
                $output->writeln("Portfolio {$area->MenuTitle}: hat schon Einträge – überspringe Beispiele.");
                continue;
            }
            foreach (self::DEMO_PROJECTS[$area->Theme] ?? [] as $i => $data) {
                [$w, $h] = $data['ratio'];
                $project = Project::create(array_diff_key($data, array_flip(['cats', 'members', 'ratio', 'gallery'])));
                $project->ParentID = $holder->ID;
                $project->Description = '<p><strong>Beispieleintrag:</strong> Dieser Text ist ein Platzhalter und wird im CMS ersetzt. '
                    . 'Hier steht, worum es ging, wer beteiligt war und was das Besondere war – gern auch mit Technik, Ablauf oder einem Zitat.</p>'
                    . '<p>Titelbild und Galerie sind generierte Platzhalter.</p>';
                $project->ImageID = $this->demoImage($area->Theme, "{$area->Theme}-$i", 1600, (int) round(1600 * $h / $w))->ID;
                $project->write();
                foreach ($data['cats'] ?? [] as $title) {
                    $project->Categories()->add($categories[$title]);
                }
                foreach ($data['members'] ?? [] as $title) {
                    $project->Members()->add($members[$title]);
                }
                for ($g = 0; $g < ($data['gallery'] ?? 0); $g++) {
                    $ratio = [[4, 3], [3, 4], [1, 1], [16, 9], [4, 5]][($i + $g) % 5];
                    $image = $this->demoImage($area->Theme, "{$area->Theme}-$i-$g", 1600, (int) round(1600 * $ratio[1] / $ratio[0]));
                    $project->Gallery()->add($image, ['SortOrder' => $g + 1]);
                }
                $project->publishRecursive();
            }
            $output->writeln("Portfolio {$area->MenuTitle}: Beispiel-Einträge angelegt.");
        }
    }

    /**
     * Platzhalterbild in den Farben des Bereichs: Verlauf mit weichen Lichtkreisen.
     */
    private function demoImage(string $theme, string $name, int $width, int $height): Image
    {
        $palettes = [
            'collective' => [[255, 49, 49], [137, 0, 116], [255, 190, 120]],
            'verein' => [[6, 197, 0], [0, 5, 137], [150, 240, 220]],
        ];
        [$a, $b, $light] = $palettes[$theme] ?? $palettes['verein'];
        mt_srand(crc32($name));
        $flip = mt_rand(0, 1);

        $img = imagecreatetruecolor($width, $height);
        // Diagonaler Verlauf
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x += 4) {
                $t = (($flip ? $width - $x : $x) / $width + $y / $height) / 2;
                $color = imagecolorallocate(
                    $img,
                    (int) ($a[0] + ($b[0] - $a[0]) * $t),
                    (int) ($a[1] + ($b[1] - $a[1]) * $t),
                    (int) ($a[2] + ($b[2] - $a[2]) * $t)
                );
                imagefilledrectangle($img, $x, $y, $x + 3, $y, $color);
            }
        }
        // Weiche Lichtpunkte
        imagealphablending($img, true);
        for ($i = 0; $i < 7; $i++) {
            $cx = mt_rand(0, $width);
            $cy = mt_rand(0, $height);
            $r = mt_rand((int) ($width * 0.08), (int) ($width * 0.35));
            for ($s = $r; $s > 0; $s -= max(2, (int) ($r / 30))) {
                $alpha = (int) (127 - 6 * (1 - $s / $r));
                imagefilledellipse($img, $cx, $cy, $s * 2, $s * 2, imagecolorallocatealpha($img, $light[0], $light[1], $light[2], $alpha));
            }
        }

        ob_start();
        imagejpeg($img, null, 82);
        $data = (string) ob_get_clean();
        imagedestroy($img);

        $image = Image::create();
        $image->setFromString($data, "Portfolio/Beispiele/$name.jpg");
        $image->Title = 'Platzhalterbild';
        $image->write();
        $image->publishSingle();
        return $image;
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
            $class = $segment === 'projekte' ? ProjectsPage::class : Page::class;
            $child = $class::create([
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
