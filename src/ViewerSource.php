<?php

declare(strict_types=1);

namespace BabelForge\BabelChromeViewerKit;

/**
 * Describes one loaded viewer source without coupling the kit to the host runtime.
 */
final readonly class ViewerSource
{
    /**
     * @param string   $title        the source title
     * @param string   $content      the source content
     * @param string   $baseUri      the base URI used to resolve relative links
     * @param bool     $local        whether the source comes from a local file
     * @param string   $type         the source type
     * @param string   $value        the source value
     * @param string   $mimeType     the source MIME type
     * @param int|null $lastModified the source last modification timestamp
     */
    public function __construct(
        public string $title,
        public string $content,
        public string $baseUri,
        public bool $local,
        public string $type,
        public string $value,
        public string $mimeType,
        public ?int $lastModified,
    ) {
    }
}
