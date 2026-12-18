<?php

declare(strict_types=1);

namespace App\Tool\Practice\Controller;

use App\Entity\User;
use App\Tool\Practice\Entity\PracticeSecret;
use App\Tool\Practice\Repository\PracticeSecretRepository;
use App\Tool\Practice\Service\SecretVault;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Passwörter teilen zwischen Inhabern und Admin, in beide Richtungen. Ver- und Entschlüsselt wird im Browser
 * (assets/controllers/practice_secret_controller.js); hier kommen nur Chiffrat und IV an (SecretVault).
 * Abholen nur mit Login UND vollständigem Link; wer angelegt hat, kann es nicht selbst abholen (sonst wäre es weg).
 */
#[Route('/practice/secrets')]
#[IsGranted(PracticeController::ROLE)]
final class PracticeSecretController extends AbstractController
{
    private const string CSRF = 'practice-secret';

    public function __construct(
        private readonly SecretVault $vault,
        private readonly PracticeSecretRepository $secrets,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route('', name: 'app_practice_secrets', methods: ['GET'])]
    public function index(): Response
    {
        $this->vault->purge();

        return $this->private($this->render('tool/practice/secrets.html.twig', [
            'secrets' => $this->secrets->findRecent(),
            'now' => $this->clock->now(),
            'lifetimes' => SecretVault::LIFETIMES,
            'me' => $this->currentUser(),
        ]));
    }

    #[Route('', name: 'app_practice_secret_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || !$this->isCsrfTokenValid(self::CSRF, (string) ($data['_token'] ?? ''))) {
            return $this->noStoreJson(['error' => 'Die Seite war zu lange offen. Bitte neu laden.'], Response::HTTP_FORBIDDEN);
        }
        try {
            $secret = $this->vault->create(
                $this->currentUser(),
                \is_string($data['label'] ?? null) ? $data['label'] : null,
                (string) ($data['ciphertext'] ?? ''),
                (string) ($data['iv'] ?? ''),
                (string) ($data['lifetime'] ?? ''),
            );
        } catch (\InvalidArgumentException $e) {
            return $this->noStoreJson(['error' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->noStoreJson([
            'id' => $secret->getId(),
            'url' => $this->generateUrl('app_practice_secret_show', ['id' => $secret->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
            'expires' => $secret->getExpiresAt()->format('d.m.Y H:i'),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'app_practice_secret_show', requirements: ['id' => '[0-9a-f]{32}'], methods: ['GET'])]
    public function show(string $id): Response
    {
        $this->vault->purge();
        $secret = $this->find($id);

        return $this->private($this->render('tool/practice/secret_show.html.twig', [
            'secret' => $secret,
            'status' => $secret->status($this->clock->now()),
            'own' => $secret->isCreatedBy($this->currentUser()),
        ]));
    }

    #[Route('/{id}/reveal', name: 'app_practice_secret_reveal', requirements: ['id' => '[0-9a-f]{32}'], methods: ['POST'])]
    public function reveal(string $id, Request $request): JsonResponse
    {
        if (!$this->isCsrfTokenValid(self::CSRF, (string) $request->headers->get('X-CSRF-Token'))) {
            return $this->noStoreJson(['error' => 'Die Seite war zu lange offen. Bitte neu laden.'], Response::HTTP_FORBIDDEN);
        }
        $secret = $this->find($id);
        $user = $this->currentUser();
        if ($secret->isCreatedBy($user)) {
            return $this->noStoreJson(['error' => 'Das hast du selbst angelegt. Abholen kann es nur die andere Seite.'], Response::HTTP_FORBIDDEN);
        }
        $payload = $this->vault->reveal($secret, $user);
        if (null === $payload) {
            return $this->noStoreJson(['error' => 'Schon abgeholt, zurückgezogen oder abgelaufen.'], Response::HTTP_GONE);
        }

        return $this->noStoreJson($payload);
    }

    #[Route('/{id}/withdraw', name: 'app_practice_secret_withdraw', requirements: ['id' => '[0-9a-f]{32}'], methods: ['POST'])]
    public function withdraw(string $id, Request $request): Response
    {
        $secret = $this->find($id);
        if (!$this->isCsrfTokenValid(self::CSRF, $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Die Seite war zu lange offen. Bitte noch einmal.');
        } elseif (!$secret->isCreatedBy($this->currentUser()) || 'waiting' !== $secret->status($this->clock->now())) {
            $this->addFlash('danger', 'Zurückziehen geht nur bei eigenen, noch nicht abgeholten Passwörtern.');
        } else {
            $this->vault->withdraw($secret);
            $this->addFlash('success', 'Zurückgezogen, der Link funktioniert nicht mehr.');
        }

        return $this->redirectToRoute('app_practice_secrets', [], Response::HTTP_SEE_OTHER);
    }

    /** @param array<string, mixed> $data */
    private function noStoreJson(array $data, int $status = Response::HTTP_OK): JsonResponse
    {
        $response = new JsonResponse($data, $status);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    private function find(string $id): PracticeSecret
    {
        return $this->secrets->find($id) ?? throw new NotFoundHttpException();
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        return $user;
    }

    private function private(Response $response): Response
    {
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
