<?php

declare(strict_types=1);

namespace App\Tests\Tool\Practice;

use App\Entity\User;
use App\Tool\Practice\Entity\EntryKind;
use App\Tool\Practice\Entity\ItemState;
use App\Tool\Practice\Entity\PracticeItem;
use App\Tool\Practice\Import\ImportException;
use App\Tool\Practice\Import\PracticeImporter;
use App\Tool\Practice\Repository\PracticeItemRepository;
use App\Tool\Practice\Service\PracticeBoard;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Abgleich YAML ↔ Datenbank: Antworten bleiben, Textänderung öffnet wieder, Fehlendes wird archiviert. */
final class PracticeImporterTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private PracticeImporter $importer;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->importer = self::getContainer()->get(PracticeImporter::class);
        PracticeTestData::reset($this->em);
    }

    public function testPreviewChangesNothingAndApplyCreates(): void
    {
        $preview = $this->importer->run(PracticeTestData::YAML, false);
        self::assertFalse($preview->applied);
        self::assertSame(['coffee-machine', 'water-plants', 'printer-notice'], $preview->created);
        self::assertSame(['general', 'devices'], $preview->areas);
        self::assertSame([], $this->items()->findAll());

        $applied = $this->importer->run(PracticeTestData::YAML, true);
        self::assertTrue($applied->applied);
        $item = $this->item('coffee-machine');
        self::assertSame('Allgemein', $item->getArea()->getTitle());
        self::assertSame("Marke und Modell reichen.", $item->getText());
        self::assertSame('2030-01-31', $item->getDueDate()?->format('Y-m-d'));
        self::assertSame('T-01 nur intern', $item->getInternalNote());
        self::assertSame(ItemState::Open, $item->getState());

        $again = $this->importer->run(PracticeTestData::YAML, true);
        self::assertFalse($again->hasChanges());
        self::assertSame(3, $again->unchanged);
    }

    public function testAnswersSurviveAndTextChangeReopens(): void
    {
        $this->importer->run(PracticeTestData::YAML, true);
        $user = $this->user();
        $board = self::getContainer()->get(PracticeBoard::class);
        $board->apply($this->item('coffee-machine'), $user, PracticeBoard::ANSWER, 'Eine rote.', false);
        $board->apply($this->item('water-plants'), $user, PracticeBoard::DONE, null, false);
        $this->em->flush();

        // Nur die interne Notiz ändert sich: Antwort und Stand bleiben, nicht wieder offen
        $yaml = str_replace('T-01 nur intern', 'T-02', PracticeTestData::YAML);
        // Titel der Aufgabe ändert sich: wieder offen mit Hinweis
        $yaml = str_replace('Pflanzen gießen', 'Pflanzen gießen und düngen', $yaml);
        $result = $this->importer->run($yaml, true);

        self::assertSame(['internal'], $result->updated['coffee-machine']);
        self::assertSame(['water-plants'], $result->reopened);
        $this->em->clear();

        $coffee = $this->item('coffee-machine');
        self::assertSame(ItemState::Answered, $coffee->getState());
        self::assertSame('Eine rote.', $coffee->getEntries()->first()->getBody());

        $plants = $this->item('water-plants');
        self::assertSame(ItemState::Open, $plants->getState());
        self::assertTrue($plants->isNeedsReview());
        self::assertSame([EntryKind::Done, EntryKind::Changed], array_map(static fn ($e) => $e->getKind(), $plants->getEntries()->getValues()));
    }

    public function testMissingAndClosedItemsAreArchivedAndCanComeBack(): void
    {
        $this->importer->run(PracticeTestData::YAML, true);
        $board = self::getContainer()->get(PracticeBoard::class);
        $board->apply($this->item('printer-notice'), $this->user(), PracticeBoard::DONE, null, false);
        $this->em->flush();

        $withoutPrinter = preg_replace('/  - key: printer-notice.*\z/s', '', PracticeTestData::YAML);
        $closedCoffee = str_replace("internal: T-01 nur intern\n", "internal: T-01 nur intern\n    status: closed\n", $withoutPrinter);
        $result = $this->importer->run($closedCoffee, true);
        self::assertEqualsCanonicalizing(['coffee-machine', 'printer-notice'], $result->archived);
        $this->em->clear();
        self::assertTrue($this->item('printer-notice')->isArchived());
        self::assertSame(ItemState::Done, $this->item('printer-notice')->getState());

        $result = $this->importer->run(PracticeTestData::YAML, true);
        self::assertEqualsCanonicalizing(['coffee-machine', 'printer-notice'], $result->restored);
        $this->em->clear();
        self::assertFalse($this->item('printer-notice')->isArchived());
    }

    public function testInvalidListIsRejectedCompletely(): void
    {
        $broken = str_replace(['type: task', 'due: 2030-01-31'], ['type: todo', 'due: 2030-02-31'], PracticeTestData::YAML)
            ."\n  - key: coffee-machine\n    area: nowhere\n    type: info\n    title: Doppelt\n    colour: blau\n";
        try {
            $this->importer->run($broken, true);
            self::fail('ImportException erwartet');
        } catch (ImportException $e) {
            $all = implode("\n", $e->errors);
            self::assertStringContainsString('`water-plants`: `type`', $all);
            self::assertStringContainsString('`due: 2030-02-31` ist kein gültiges Datum', $all);
            self::assertStringContainsString('Schlüssel doppelt', $all);
            self::assertStringContainsString('Bereich `nowhere`', $all);
            self::assertStringContainsString('unbekanntes Feld `colour`', $all);
        }
        self::assertSame([], $this->items()->findAll());
    }

    private function items(): PracticeItemRepository
    {
        return self::getContainer()->get(PracticeItemRepository::class);
    }

    private function item(string $key): PracticeItem
    {
        $item = $this->items()->findOneBy(['key' => $key]);
        self::assertNotNull($item, $key);

        return $item;
    }

    private function user(): User
    {
        $user = (new User())->setEmail(PracticeTestData::EMAIL_PREFIX.bin2hex(random_bytes(4)).'@example.test')->setDisplayName('Inhaberin '.bin2hex(random_bytes(3)))->setPassword('x')->setRoles(['ROLE_PRACTICE']);
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }
}
