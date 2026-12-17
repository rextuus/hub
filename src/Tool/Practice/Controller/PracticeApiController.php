<?php

declare(strict_types=1);

namespace App\Tool\Practice\Controller;

use App\Tool\Practice\Export\PracticeExporter;
use App\Tool\Practice\Import\ImportException;
use App\Tool\Practice\Import\PracticeImporter;
use App\Tool\Practice\Security\PracticeTokenHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Schnittstelle für das Sync-Skript (praxis-security/scripts/inhaber-sync.sh). Nur mit API-Token
 * (Firewall practice_api, PracticeTokenHandler), ohne Sitzung und Cookies.
 *
 *   POST /api/practice/import          Body = YAML-Liste. Vorschau, ändert nichts.
 *   POST /api/practice/import?apply=1  übernimmt die Änderungen.
 *   GET  /api/practice/export          Markdown; ?format=json für maschinelle Auswertung.
 */
#[Route('/api/practice')]
#[IsGranted(PracticeTokenHandler::ROLE)]
final class PracticeApiController extends AbstractController
{
    #[Route('/import', name: 'app_practice_api_import', methods: ['POST'])]
    public function import(Request $request, PracticeImporter $importer): Response
    {
        $apply = $request->query->getBoolean('apply');
        try {
            $result = $importer->run($request->getContent(), $apply);
        } catch (ImportException $e) {
            return $this->noStore(new JsonResponse(['applied' => false, 'errors' => $e->errors], Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        return $this->noStore(new JsonResponse($result->toArray()));
    }

    #[Route('/export', name: 'app_practice_api_export', methods: ['GET'])]
    public function export(Request $request, PracticeExporter $exporter): Response
    {
        if ('json' === $request->query->getString('format')) {
            return $this->noStore(new JsonResponse($exporter->data()));
        }

        return $this->noStore(new Response($exporter->markdown(), Response::HTTP_OK, ['Content-Type' => 'text/markdown; charset=UTF-8']));
    }

    private function noStore(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
