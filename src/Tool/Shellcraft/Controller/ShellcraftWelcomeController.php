<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Controller;

use App\Tool\Shellcraft\Content\ContentRepository;
use App\Tool\Shellcraft\Content\Module;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Öffentliche Willkommensseite (Gäste-Kachel auf der Startseite, entschieden 03.12.2026): zeigt, was Shellcraft ist,
 * und führt zu „Mit Einladungscode mitmachen“ bzw. zur Anmeldung. Angemeldete landen direkt auf der Übersicht.
 * Freigegeben in security.yaml (access_control) vor der Regel für ^/shellcraft.
 */
final class ShellcraftWelcomeController extends AbstractController
{
    #[Route('/shellcraft/willkommen', name: 'app_shellcraft_welcome', methods: ['GET'], priority: 10)]
    public function __invoke(ContentRepository $content): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('app_shellcraft_index');
        }
        $byArea = [];
        foreach ($content->modules() as $module) {
            if ([] !== $module->lessons) {
                $byArea[$module->area][] = $module;
            }
        }

        return $this->render('tool/shellcraft/welcome.html.twig', [
            'areas' => array_intersect_key($byArea, array_flip(Module::AREAS)),
            'lessons' => array_sum(array_map(static fn (Module $m): int => \count($m->lessons), $content->modules())),
        ]);
    }
}
