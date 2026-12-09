<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Content;

use App\Tool\Shellcraft\Checker\AnswerChecker;

/**
 * Prüft alle Inhalte: Aufbau (über ContentRepository::read(), bricht beim ersten Strukturfehler ab) und danach
 * je Aufgabe, ob die Musterlösung die eigene Prüfung besteht – und ob die kaputte Datei einer fix-Aufgabe sie
 * nicht schon besteht.
 */
final readonly class ContentValidator
{
    public function __construct(
        private ContentRepository $content,
        private AnswerChecker $checker,
    ) {
    }

    /** @return array{errors: list<string>, modules: int, lessons: int, exercises: int} */
    public function validate(): array
    {
        try {
            $data = $this->content->read();
        } catch (ContentException $e) {
            return ['errors' => [$e->getMessage()], 'modules' => 0, 'lessons' => 0, 'exercises' => 0];
        }

        $errors = [];
        foreach ($data['exercises'] as $id => $step) {
            $where = basename(\dirname($data['lessons'][$step->lessonId]->file)).'/'.basename($data['lessons'][$step->lessonId]->file).' ('.$step->shortId().')';
            switch ($step->type) {
                case Step::COMMAND:
                case Step::TERMINAL:
                    if (!$this->checker->check($step, (string) $step->solution)) {
                        $errors[] = \sprintf('%s: Die Musterlösung „%s“ besteht die eigene Prüfung nicht.', $where, $step->solution);
                    }
                    break;
                case Step::FIX:
                    if (!$this->checker->check($step, (string) $step->solution)) {
                        $errors[] = $where.': Die Musterlösung besteht die eigene Prüfung nicht.';
                    }
                    if ($this->checker->check($step, $step->broken)) {
                        $errors[] = $where.': Schon die kaputte Datei besteht die Prüfung – die Regeln sind zu locker.';
                    }
                    break;
                case Step::CLOZE:
                    [$before, $after] = $step->gapParts();
                    foreach ($step->answers as $answer) {
                        if (str_contains(mb_strtolower($before.$after), mb_strtolower($answer))) {
                            $errors[] = \sprintf('%s: Die Lösung „%s“ steht schon im Satz – das verrät die Antwort.', $where, $answer);
                        }
                    }
                    break;
                case Step::NUMBER:
                    if (!$this->checker->check($step, implode('; ', $step->answers))) {
                        $errors[] = $where.': Die Lösung besteht die eigene Prüfung nicht (answer prüfen).';
                    }
                    break;
            }
            if (Step::TERMINAL === $step->type) {
                foreach (array_keys($step->scenario) as $command) {
                    if ($this->checker->check($step, $command)) {
                        $errors[] = \sprintf('%s: „%s“ steht im scenario und löst zugleich die Aufgabe – Ausgabe gehört dann in goal_output.', $where, $command);
                    }
                }
            }
        }

        // Führung (Module::isTour(), entschieden 09.12.2026): Die Aufgaben stehen gesammelt am Ende, damit die
        // Erklärung nicht von Fragen unterbrochen wird.
        foreach ($data['modules'] as $module) {
            if (!$module->isTour()) {
                continue;
            }
            foreach ($module->lessons as $lesson) {
                $exercise = null;
                foreach ($lesson->steps as $step) {
                    if ($step->isExercise()) {
                        $exercise = $step->shortId();
                        continue;
                    }
                    if (null !== $exercise) {
                        $errors[] = \sprintf(
                            '%s: Führung – „%s“ erklärt noch etwas, obwohl mit „%s“ die Aufgaben schon begonnen haben. Im Bereich %s gehören alle Aufgaben ans Ende.',
                            basename($lesson->file), $step->title ?? mb_substr($step->text, 0, 30), $exercise, $module->area
                        );
                        break;
                    }
                }
            }
        }

        return [
            'errors' => $errors,
            'modules' => \count($data['modules']),
            'lessons' => \count($data['lessons']),
            'exercises' => \count($data['exercises']),
        ];
    }
}
