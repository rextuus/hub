<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Twig;

use App\Entity\User;
use App\Tool\Shellcraft\Service\WordService;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Attribute\AsTwigFunction;

/** `sc_word_popup()` im Shellcraft-Layout: die Aufgabe für das Popup „Fremdwort des Tages“ oder null. */
final readonly class WordPopupExtension
{
    public function __construct(
        private WordService $words,
        private Security $security,
    ) {
    }

    #[AsTwigFunction('sc_word_popup')]
    public function popup(): ?string
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $this->words->takePopup($user) : null;
    }
}
