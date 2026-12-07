<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Controller;

use App\Entity\User;
use App\Tool\Shellcraft\Content\ContentRepository;
use App\Tool\Shellcraft\Content\Module;
use App\Tool\Shellcraft\Service\BadgeService;
use App\Tool\Shellcraft\Service\LeaderboardService;
use App\Tool\Shellcraft\Service\ProgressService;
use App\Tool\Shellcraft\Service\StatsService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Shellcraft: Terminal & Homelab-Werkzeuge spielerisch lernen. Nur für angemeldete Benutzer (access_control
 * ^/shellcraft). Inhalte kommen aus content/shellcraft/, der Fortschritt hängt am User.
 */
#[Route('/shellcraft')]
#[IsGranted('ROLE_USER')]
final class ShellcraftController extends AbstractController
{
    /** Diese Namen dürfen keine Modul-IDs sein (ContentRepository prüft das). */
    public const array RESERVED = ['review', 'leaderboard', 'stats', 'settings', 'willkommen', 'wort'];

    public function __construct(
        private readonly ContentRepository $content,
        private readonly StatsService $stats,
        private readonly ProgressService $progress,
    ) {
    }

    #[Route('', name: 'app_shellcraft_index', methods: ['GET'])]
    public function index(BadgeService $badges, LeaderboardService $leaderboard): Response
    {
        $user = $this->currentUser();
        $earned = $badges->earned($user);

        return $this->private($this->render('tool/shellcraft/index.html.twig', [
            'hud' => $this->stats->hud($user),
            'modules' => $this->stats->modules($user),
            'recommended' => $this->stats->recommended($user),
            'recommendedByArea' => array_combine(Module::AREAS, array_map(fn (string $area) => $this->stats->recommended($user, $area), Module::AREAS)),
            'continue' => $this->stats->continueLesson($user),
            'due' => \count($this->stats->dueExerciseIds($user)),
            'boxes' => $this->stats->boxCounts($user),
            'board' => $leaderboard->board($user, 'week', 5),
            'badges' => array_map(BadgeService::describe(...), \array_slice(array_reverse($earned), 0, 3)),
            'badgeCount' => \count($earned),
            'badgeTotal' => \count(BadgeService::BADGES),
            'nextBadge' => BadgeService::describe(array_values(array_diff(array_keys(BadgeService::BADGES), $earned))[0] ?? 'first-lesson'),
            'allBadges' => [] === array_diff(array_keys(BadgeService::BADGES), $earned),
        ]));
    }

    #[Route('/review', name: 'app_shellcraft_review', methods: ['GET'])]
    public function review(): Response
    {
        $this->currentUser();

        return $this->private($this->render('tool/shellcraft/player.html.twig', [
            'lessonId' => '',
            'mode' => 'review',
            'title' => 'Wiederholung',
        ]));
    }

    /** Fremdwörter üben: fünf Aufgaben aus dem Bereich Sprache (WordService::pick). */
    #[Route('/wort', name: 'app_shellcraft_words', methods: ['GET'])]
    public function words(): Response
    {
        $this->currentUser();

        return $this->private($this->render('tool/shellcraft/player.html.twig', [
            'lessonId' => '',
            'mode' => 'words',
            'title' => 'Fremdwörter üben',
        ]));
    }

    #[Route('/leaderboard', name: 'app_shellcraft_leaderboard', methods: ['GET'])]
    public function leaderboard(Request $request, LeaderboardService $leaderboard): Response
    {
        $user = $this->currentUser();
        $scope = 'total' === $request->query->get('scope') ? 'total' : 'week';

        return $this->private($this->render('tool/shellcraft/leaderboard.html.twig', [
            'hud' => $this->stats->hud($user),
            'scope' => $scope,
            'board' => $leaderboard->board($user, $scope, 50),
            'profile' => $this->progress->profile($user),
        ]));
    }

    #[Route('/settings', name: 'app_shellcraft_settings', methods: ['POST'])]
    public function settings(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->currentUser();
        if (!$this->isCsrfTokenValid('shellcraft-settings', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $profile = $this->progress->profile($user);
        $profile->setShowOnLeaderboard($request->request->getBoolean('showOnLeaderboard'));
        if ($request->request->has('dailyGoal')) {
            // nur das Formular in der Statistik hat diese Felder (die Rangliste schickt nur showOnLeaderboard)
            $profile->setDailyGoal($request->request->getInt('dailyGoal', $profile->getDailyGoal()));
            $profile->setWordPopup($request->request->getBoolean('wordPopup'));
        }
        $em->flush();

        $back = (string) $request->request->get('back');

        return $this->redirectToRoute(\in_array($back, ['app_shellcraft_leaderboard', 'app_shellcraft_stats'], true) ? $back : 'app_shellcraft_index');
    }

    #[Route('/stats', name: 'app_shellcraft_stats', methods: ['GET'])]
    public function stats(BadgeService $badges): Response
    {
        $user = $this->currentUser();
        $earned = $badges->earned($user);

        return $this->private($this->render('tool/shellcraft/stats.html.twig', [
            'hud' => $this->stats->hud($user),
            'heatmap' => $this->stats->heatmap($user),
            'accuracy' => $this->stats->accuracyByModule($user),
            'weakest' => $this->stats->weakest($user),
            'boxes' => $this->stats->boxCounts($user),
            'profile' => $this->progress->profile($user),
            'badges' => array_map(static fn (string $id): array => BadgeService::describe($id) + ['earned' => \in_array($id, $earned, true)], array_keys(BadgeService::BADGES)),
        ]));
    }

    #[Route('/{module}', name: 'app_shellcraft_module', requirements: ['module' => '[a-z0-9][a-z0-9-]*'], methods: ['GET'])]
    public function module(string $module): Response
    {
        $user = $this->currentUser();
        $mod = $this->content->module($module) ?? throw new NotFoundHttpException();
        $cards = $this->stats->cardsByExercise($user);
        $lessons = [];
        foreach ($mod->lessons as $lesson) {
            $progress = $this->progress->lessonProgress($user, $lesson->id);
            $lessons[] = [
                'lesson' => $lesson,
                'state' => match (true) {
                    $progress?->isCompleted() => 'done',
                    null !== $progress && $progress->getCurrentStep() > 0 => 'started',
                    default => 'open',
                },
                'progress' => $progress,
                'mastered' => $this->stats->isMastered($lesson, $cards),
            ];
        }

        return $this->private($this->render('tool/shellcraft/module.html.twig', [
            'hud' => $this->stats->hud($user),
            'module' => $mod,
            'lessons' => $lessons,
            'recommended' => $this->stats->recommended($user, $mod->area),
        ]));
    }

    #[Route('/{module}/{lesson}', name: 'app_shellcraft_lesson', requirements: ['module' => '[a-z0-9][a-z0-9-]*', 'lesson' => '[a-z0-9][a-z0-9-]*'], methods: ['GET'])]
    public function lesson(string $module, string $lesson): Response
    {
        $this->currentUser();
        $found = $this->content->module($module)?->lesson($lesson) ?? throw new NotFoundHttpException();

        return $this->private($this->render('tool/shellcraft/player.html.twig', [
            'lessonId' => $found->id,
            'mode' => 'lesson',
            'title' => $found->title,
        ]));
    }

    private function currentUser(): User
    {
        $user = $this->getUser();

        return $user instanceof User ? $user : throw $this->createAccessDeniedException();
    }

    /** Persönliche Seiten: nicht in Caches, nicht in Suchmaschinen. */
    private function private(Response $response): Response
    {
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
