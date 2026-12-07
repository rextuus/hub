<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Content;

use App\Tool\Shellcraft\Controller\ShellcraftController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Lädt Module, Lektionen und Aufgaben aus content/shellcraft/ (YAML im Repo, nicht in der DB).
 *
 * Gecacht wird das Ergebnis unter einem Fingerabdruck aus Dateinamen, Größen und Änderungszeiten: Eine geänderte
 * Datei wird sofort neu gelesen, ohne Cache leeren. Kaputte Dateien werfen ContentException;
 * `app:shellcraft:validate` (und der Test dazu) findet sie vorher.
 */
class ContentRepository
{
    /** @var array{modules: list<Module>, lessons: array<string, Lesson>, exercises: array<string, Step>}|null */
    private ?array $data = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/content/shellcraft')]
        private readonly string $dir,
        #[Autowire(service: 'cache.app')]
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<Module> */
    public function modules(): array
    {
        return $this->load()['modules'];
    }

    public function module(string $id): ?Module
    {
        foreach ($this->modules() as $module) {
            if ($module->id === $id) {
                return $module;
            }
        }

        return null;
    }

    public function lesson(string $id): ?Lesson
    {
        return $this->load()['lessons'][$id] ?? null;
    }

    public function exercise(string $id): ?Step
    {
        return $this->load()['exercises'][$id] ?? null;
    }

    /** @return array<string, Lesson> */
    public function lessons(): array
    {
        return $this->load()['lessons'];
    }

    /** @return array<string, Step> */
    public function exercises(): array
    {
        return $this->load()['exercises'];
    }

    /** @return array{modules: list<Module>, lessons: array<string, Lesson>, exercises: array<string, Step>} */
    private function load(): array
    {
        if (null !== $this->data) {
            return $this->data;
        }
        // Auch der Parser und die Inhaltsklassen gehören dazu: ändern sie sich, passt der alte Cache nicht mehr
        $files = [...$this->files(), __DIR__.'/Step.php', __DIR__.'/Lesson.php', __DIR__.'/Module.php', __DIR__.'/LessonParser.php', __DIR__.'/../Math/Graph.php'];
        $fingerprint = hash('xxh128', implode('|', array_map(
            static fn (string $f): string => $f.':'.filesize($f).':'.filemtime($f),
            $files,
        )));

        return $this->data = $this->cache->get('shellcraft_content_'.$fingerprint, fn (): array => $this->read());
    }

    /** @return list<string> */
    private function files(): array
    {
        if (!is_dir($this->dir)) {
            return [];
        }
        $files = [];
        foreach ((new Finder())->files()->in($this->dir)->name('*.yaml')->sortByName() as $file) {
            $files[] = $file->getPathname();
        }

        return $files;
    }

    /**
     * Liest alles neu ein und prüft dabei die Struktur (auch die Verweise zwischen Dateien).
     *
     * @return array{modules: list<Module>, lessons: array<string, Lesson>, exercises: array<string, Step>}
     */
    public function read(): array
    {
        $index = $this->yaml($this->dir.'/modules.yaml');
        if (!\is_array($index['modules'] ?? null) || !array_is_list($index['modules'])) {
            throw new ContentException('modules.yaml: Schlüssel „modules“ mit einer Liste fehlt.');
        }

        $parser = new LessonParser();
        $modules = [];
        $lessons = [];
        $exercises = [];
        foreach ($index['modules'] as $position => $m) {
            $at = \sprintf('modules.yaml modules[%d]', $position);
            if (!\is_array($m)) {
                throw new ContentException($at.': kein Eintrag mit Schlüsseln.');
            }
            $unknown = array_diff(array_keys($m), ['id', 'title', 'description', 'icon', 'color', 'area']);
            if ([] !== $unknown) {
                throw new ContentException(\sprintf('%s: unbekannte Schlüssel %s.', $at, implode(', ', $unknown)));
            }
            foreach (['id', 'title', 'description', 'icon', 'color'] as $key) {
                if (!\is_string($m[$key] ?? null) || '' === trim($m[$key])) {
                    throw new ContentException(\sprintf('%s: %s fehlt.', $at, $key));
                }
            }
            $id = $m['id'];
            if (!preg_match(LessonParser::ID_PATTERN, $id)) {
                throw new ContentException(\sprintf('%s: id „%s“ darf nur a–z, 0–9 und - enthalten.', $at, $id));
            }
            if (\in_array($id, ShellcraftController::RESERVED, true)) {
                throw new ContentException(\sprintf('%s: id „%s“ ist für eine Seite reserviert (%s).', $at, $id, implode(', ', ShellcraftController::RESERVED)));
            }
            $area = $m['area'] ?? Module::TERMINAL;
            if (!\in_array($area, Module::AREAS, true)) {
                throw new ContentException(\sprintf('%s: area muss eins von %s sein.', $at, implode(', ', Module::AREAS)));
            }
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $m['color'])) {
                throw new ContentException(\sprintf('%s: color muss eine Hex-Farbe wie #3fb950 sein.', $at));
            }
            foreach ($modules as $existing) {
                if ($existing->id === $id) {
                    throw new ContentException(\sprintf('%s: Modul „%s“ gibt es doppelt.', $at, $id));
                }
            }

            $moduleLessons = [];
            $moduleDir = $this->dir.'/'.$id;
            $files = is_dir($moduleDir) ? (new Finder())->files()->in($moduleDir)->depth(0)->name('*.yaml')->sortByName() : [];
            foreach ($files as $file) {
                if (!preg_match('/^\d{2}-([a-z0-9][a-z0-9-]*)\.yaml$/', $file->getFilename(), $match)) {
                    throw new ContentException(\sprintf('%s/%s: Dateiname muss „NN-name.yaml“ sein (z. B. 01-grep.yaml).', $id, $file->getFilename()));
                }
                $lesson = $parser->parse($this->yaml($file->getPathname()), $file->getPathname(), $id, $match[1]);
                if (isset($lessons[$lesson->id])) {
                    throw new ContentException(\sprintf('%s/%s: Lektion „%s“ gibt es doppelt.', $id, $file->getFilename(), $lesson->id));
                }
                $lessons[$lesson->id] = $moduleLessons[] = $lesson;
                foreach ($lesson->exercises() as $exercise) {
                    $exercises[(string) $exercise->id] = $exercise;
                }
            }

            $modules[] = new Module($id, $m['title'], $m['description'], $m['icon'], strtolower($m['color']), $position, $moduleLessons, $area);
        }

        return ['modules' => $modules, 'lessons' => $lessons, 'exercises' => $exercises];
    }

    /** @return array<mixed> */
    private function yaml(string $file): array
    {
        if (!is_file($file)) {
            throw new ContentException(basename($file).': Datei fehlt.');
        }
        try {
            $data = Yaml::parseFile($file);
        } catch (ParseException $e) {
            throw new ContentException(\sprintf('%s: kein gültiges YAML: %s', basename(\dirname($file)).'/'.basename($file), $e->getMessage()), previous: $e);
        }
        if (!\is_array($data)) {
            throw new ContentException(basename($file).': erwartet eine Zuordnung auf oberster Ebene.');
        }

        return $data;
    }
}
