<?php

declare(strict_types=1);

namespace App\Tool\Practice\Controller;

use App\Tool\Practice\Entity\PracticeBackup;
use App\Tool\Practice\Repository\PracticeBackupRepository;
use App\Tool\Practice\Security\PracticeTokenHandler;
use App\Tool\Practice\Service\BackupStore;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Verschlüsselte Sicherungen von praxis-security (scripts/backup.sh). Nur mit Backup-Token (ROLE_PRACTICE_BACKUP).
 * Bewusst ohne Löschen oder Überschreiben: Aufgeräumt wird nur nach BackupRetention.
 *
 *   POST /api/practice/backups          Body = age-Datei, Kopfzeile X-Content-SHA256
 *   GET  /api/practice/backups          Liste, neueste zuerst
 *   GET  /api/practice/backups/{id}     Datei herunterladen ({id} = Zahl oder latest)
 */
#[Route('/api/practice/backups')]
#[IsGranted(PracticeTokenHandler::ROLE_BACKUP)]
final class PracticeBackupApiController extends AbstractController
{
    public function __construct(private readonly PracticeBackupRepository $backups)
    {
    }

    #[Route('', name: 'app_practice_backup_upload', methods: ['POST'])]
    public function upload(Request $request, BackupStore $store): Response
    {
        try {
            $result = $store->store($request->getContent(), $request->headers->get('X-Content-SHA256'));
        } catch (\InvalidArgumentException $e) {
            return $this->noStore(new JsonResponse(['error' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        return $this->noStore(new JsonResponse([...$result['backup']->toArray(), 'pruned' => $result['pruned'], 'stored' => \count($this->backups->findNewestFirst())], Response::HTTP_CREATED));
    }

    #[Route('', name: 'app_practice_backup_list', methods: ['GET'])]
    public function list(): Response
    {
        return $this->noStore(new JsonResponse(array_map(static fn (PracticeBackup $b): array => $b->toArray(), $this->backups->findNewestFirst())));
    }

    #[Route('/{id}', name: 'app_practice_backup_download', requirements: ['id' => '\d+|latest'], methods: ['GET'])]
    public function download(string $id): Response
    {
        $backup = 'latest' === $id ? $this->backups->findLatest() : $this->backups->find((int) $id);
        $data = null === $backup ? null : $this->backups->findData($backup);
        if (null === $backup || null === $data) {
            throw new NotFoundHttpException();
        }

        return $this->noStore(new Response($data->getData(), Response::HTTP_OK, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => \sprintf('attachment; filename="praxis-security-%d-%s.tar.gz.age"', $backup->getId(), $backup->getCreatedAt()->format('Ymd-His')),
            'X-Content-SHA256' => $backup->getSha256(),
            'X-Backup-Id' => (string) $backup->getId(),
            'X-Backup-Created' => $backup->getCreatedAt()->format(\DATE_ATOM),
        ]));
    }

    private function noStore(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
