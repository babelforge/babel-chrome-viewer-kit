<?php

declare(strict_types=1);

namespace BabelForge\BabelChromeViewerKit;

/**
 * Carries data needed by the shared Open With viewer control.
 */
final readonly class OpenWithView
{
    /**
     * @param string $extension the source file extension
     * @param string $sourceId  the registered BabelChrome source id
     * @param bool   $enabled   whether Open With can be used for this source
     */
    public function __construct(
        public string $extension,
        public string $sourceId,
        public bool $enabled,
    ) {
    }
}
