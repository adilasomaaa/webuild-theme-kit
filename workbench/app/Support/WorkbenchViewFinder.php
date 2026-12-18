<?php

namespace App\Support;

use Illuminate\Filesystem\Filesystem;
use Illuminate\View\FileViewFinder;
use InvalidArgumentException;
use Webuild\ThemeKit\ThemeRegistry;

/**
 * Resolves dot-notation theme views (`themes.{key}.*`) directly from ThemeRegistry
 * without requiring filesystem symlinks under workbench/views/themes/{key}.
 */
class WorkbenchViewFinder extends FileViewFinder
{
    public function __construct(
        Filesystem $files,
        array $paths,
        ?array $extensions = null,
        private readonly ?ThemeRegistry $registry = null,
    ) {
        parent::__construct($files, $paths, $extensions);
    }

    public function find($view)
    {
        $view = trim($view);

        if (isset($this->views[$view])) {
            return $this->views[$view];
        }

        if (! $this->hasHintInformation($view) && preg_match('/^themes\.([a-z0-9_-]+)\.(.+)$/', $view, $matches)) {
            $theme = $this->registry?->get($matches[1]);
            $basePath = is_array($theme) ? ($theme['base_path'] ?? null) : null;

            if (is_string($basePath) && $basePath !== '') {
                $basePath = rtrim($basePath, "/\\");
                $viewsPath = is_dir($basePath . '/views') ? $basePath . '/views' : $basePath;

                try {
                    return $this->views[$view] = $this->findInPaths($matches[2], [$viewsPath]);
                } catch (InvalidArgumentException) {
                    // Fall through to standard workbench view paths.
                }
            }
        }

        return parent::find($view);
    }
}
