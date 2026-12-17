<?php

declare(strict_types=1);

namespace App\Tool\Practice\Controller;

use App\Entity\User;
use App\Tool\Practice\Entity\PracticeItem;
use App\Tool\Practice\Repository\PracticeItemRepository;
use App\Tool\Practice\Service\PracticeBoard;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Liste für die Praxisinhaber: Fragen beantworten, Aufgaben abhaken, Hinweise bestätigen. Nur ROLE_PRACTICE
 * (Konten per app:practice:create-user); Admins erben die Rolle und sehen zusätzlich interne Notizen, Rückfrage,
 * Archiv. Die Punkte selbst kommen per Import (PracticeImporter), hier entstehen nur Stand und Verlauf.
 */
#[Route('/practice')]
#[IsGranted(self::ROLE)]
final class PracticeController extends AbstractController
{
    public const string ROLE = 'ROLE_PRACTICE';
    public const array VIEWS = ['open', 'all', 'closed', 'archive'];

    public function __construct(
        private readonly PracticeItemRepository $items,
        private readonly PracticeBoard $board,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route('', name: 'app_practice_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $admin = $this->isGranted('ROLE_ADMIN');
        $view = $request->query->getString('view', 'open');
        if (!\in_array($view, self::VIEWS, true) || ('archive' === $view && !$admin)) {
            $view = 'open';
        }
        $today = $this->clock->now()->setTime(0, 0);

        $active = $this->items->findForBoard(false);
        $shown = 'archive' === $view ? $this->items->findForBoard(true) : array_values(array_filter($active, static fn (PracticeItem $i): bool => match ($view) {
            'open' => $i->getState()->isOpen(),
            'closed' => !$i->getState()->isOpen(),
            default => true,
        }));

        $groups = [];
        foreach ($shown as $item) {
            $groups[$item->getArea()->getKey()] ??= ['area' => $item->getArea(), 'items' => []];
            $groups[$item->getArea()->getKey()]['items'][] = $item;
        }
        $actions = [];
        foreach ($shown as $item) {
            $actions[$item->getKey()] = array_map(static fn (string $a): array => ['action' => $a, 'label' => PracticeBoard::actionLabel($a, $item)], $this->board->actionsFor($item, $admin));
        }

        $response = $this->render('tool/practice/index.html.twig', [
            'view' => $view,
            'groups' => array_values($groups),
            'actions' => $actions,
            'admin' => $admin,
            'today' => $today,
            'maxLength' => PracticeBoard::MAX_BODY_LENGTH,
            'counts' => [
                'open' => \count(array_filter($active, static fn (PracticeItem $i): bool => $i->getState()->isOpen())),
                'due' => \count(array_filter($active, static fn (PracticeItem $i): bool => $i->isDueWithin($today, 7))),
                'review' => \count(array_filter($active, static fn (PracticeItem $i): bool => $i->isNeedsReview() && $i->getState()->isOpen())),
                'closed' => \count(array_filter($active, static fn (PracticeItem $i): bool => !$i->getState()->isOpen())),
                'all' => \count($active),
            ],
        ]);

        return $this->private($response);
    }

    #[Route('/items/{key}', name: 'app_practice_item_action', requirements: ['key' => '[a-z0-9][a-z0-9-]{0,63}'], methods: ['POST'])]
    public function act(string $key, Request $request, EntityManagerInterface $em): Response
    {
        $admin = $this->isGranted('ROLE_ADMIN');
        $item = $this->items->findOneBy(['key' => $key]);
        if (null === $item || ($item->isArchived() && !$admin)) {
            throw new NotFoundHttpException();
        }
        $view = $request->request->getString('view', 'open');
        $back = $this->generateUrl('app_practice_index', ['view' => \in_array($view, self::VIEWS, true) ? $view : 'open']).'#item-'.$item->getKey();

        if (!$this->isCsrfTokenValid('practice-item-'.$item->getKey(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Die Seite war zu lange offen. Bitte noch einmal versuchen.');

            return $this->redirect($back, Response::HTTP_SEE_OTHER);
        }
        $user = $this->getUser();
        \assert($user instanceof User);

        try {
            $entry = $this->board->apply($item, $user, $request->request->getString('action'), $request->request->getString('body'), $admin);
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('danger', $e->getMessage());
            // Text nicht verlieren: beim nächsten Laden wieder ins Feld
            $request->getSession()->set('practice_draft_'.$item->getKey(), mb_substr($request->request->getString('body'), 0, PracticeBoard::MAX_BODY_LENGTH));

            return $this->redirect($back, Response::HTTP_SEE_OTHER);
        }
        $em->flush();
        $request->getSession()->remove('practice_draft_'.$item->getKey());
        $this->addFlash('success', \sprintf('„%s“: %s.', $item->getTitle(), $entry->getKind()->label()));

        return $this->redirect($back, Response::HTTP_SEE_OTHER);
    }

    private function private(Response $response): Response
    {
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
