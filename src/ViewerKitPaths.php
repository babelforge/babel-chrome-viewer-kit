<?php

declare(strict_types=1);

namespace BabelForge\BabelChromeViewerKit;

/**
 * Exposes package paths needed by Symfony viewer modules.
 */
final readonly class ViewerKitPaths
{
    /**
     * Returns the package template directory.
     *
     * @return string the template directory
     */
    public static function templatesDirectory(): string
    {
        return dirname(__DIR__).'/templates';
    }

    /**
     * Returns the package AssetMapper source directory.
     *
     * @return string the asset source directory
     */
    public static function assetsDirectory(): string
    {
        return dirname(__DIR__).'/assets';
    }
}
