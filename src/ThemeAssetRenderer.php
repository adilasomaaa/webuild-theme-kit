<?php

namespace Webuild\ThemeKit;

use Illuminate\Support\Facades\File;

class ThemeAssetRenderer
{
    public static function resolveThemeRoot(string $themeKey): ?string
    {
        if (! preg_match('/^[a-z0-9_-]+$/', $themeKey)) {
            return null;
        }

        if (function_exists('app') && app()->bound(ThemeRegistry::class)) {
            $registered = app(ThemeRegistry::class)->get($themeKey);
            $basePath = is_array($registered) ? ($registered['base_path'] ?? null) : null;
            if (is_string($basePath) && $basePath !== '' && is_file($basePath.'/theme.json')) {
                return rtrim($basePath, "/\\");
            }
        }

        $fallback = dirname(__DIR__, 2).'/themes/'.$themeKey;

        return is_file($fallback.'/theme.json') ? $fallback : null;
    }

    public static function render(string $themeKey): string
    {
        $root = self::resolveThemeRoot($themeKey);
        if ($root === null) {
            return '';
        }
        $manifestPath = $root.'/theme.json';
        $manifest = json_decode(File::get($manifestPath), true);
        if (! is_array($manifest)) {
            return '';
        }
        $html = '';
        foreach (($manifest['assets']['styles'] ?? []) as $asset) {
            $path = is_array($asset) ? ($asset['path'] ?? '') : $asset;
            $url = self::url($root, $themeKey, $path, 'css');
            if ($url) {
                $html .= '<link rel="stylesheet" href="'.e($url).'">';
            }
        }
        foreach (($manifest['assets']['scripts'] ?? []) as $asset) {
            $path = is_array($asset) ? ($asset['path'] ?? '') : $asset;
            $type = is_array($asset) ? ($asset['type'] ?? 'classic') : 'classic';
            $url = self::url($root, $themeKey, $path, 'js');
            if ($url) {
                $html .= '<script'.($type === 'module' ? ' type="module"' : ' defer').' src="'.e($url).'"></script>';
            }
        }

        return $html;
    }

    private static function url(string $root, string $themeKey, mixed $path, string $extension): ?string
    {
        if (! is_string($path) || ! preg_match('#^dist/[a-zA-Z0-9_./-]+\.'.preg_quote($extension, '#').'$#', $path) || str_contains($path, '..')) {
            return null;
        }
        $dist = realpath($root.'/dist');
        $file = realpath($root.'/'.$path);
        if (! $dist || ! $file || ! str_starts_with($file, $dist.DIRECTORY_SEPARATOR) || ! is_file($file)) {
            return null;
        }

        return url('/theme-assets/'.$themeKey.'/'.$path);
    }
}
