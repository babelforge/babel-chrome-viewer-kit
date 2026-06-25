<?php

declare(strict_types=1);

namespace BabelForge\BabelChromeViewerKit;

/**
 * Builds Open With view models from document source metadata.
 */
final readonly class OpenWithViewFactory
{
    /**
     * Creates an Open With view model for one viewer source.
     *
     * @param string $sourceId the registered source identifier
     * @param string $value    the source value
     * @param bool   $local    whether the source is local
     *
     * @return OpenWithView the Open With view model
     */
    public function create(string $sourceId, string $value, bool $local): OpenWithView
    {
        return new OpenWithView(
            strtolower(pathinfo($value, PATHINFO_EXTENSION)),
            $sourceId,
            $local && '' !== $sourceId,
        );
    }
}
