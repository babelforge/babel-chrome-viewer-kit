<?php

declare(strict_types=1);

namespace BabelForge\BabelChrome\LocalViewer\Module;

use Symfony\Component\HttpFoundation\Request;

/**
 * Exposes BabelChrome runtime helpers to a process-owned module.
 */
final readonly class ModuleRuntimeContext
{
    /**
     * @param string $baseUrl   the local service base URL
     * @param string $token     the local service access token
     * @param string $sourceUrl the source BabelChrome URL
     */
    public function __construct(
        public string $baseUrl,
        public string $token,
        public string $sourceUrl,
    ) {
    }

    /**
     * Creates a runtime context from a proxied module request.
     *
     * @param Request $request the current request
     *
     * @return self the runtime context
     */
    public static function fromRequest(Request $request): self
    {
        $baseUrlHeaderValue = $request->headers->get('X-BabelChrome-Local-Service-Base-Url', '');
        $tokenHeaderValue = $request->headers->get('X-BabelChrome-Local-Service-Token', '');
        $sourceUrlHeaderValue = $request->headers->get('X-BabelChrome-Source-Url', '');
        $tokenValue = $request->query->get('token', '');
        $sourceUrlValue = $request->query->get('sourceUrl', '');
        $baseUrlHeader = is_string($baseUrlHeaderValue) ? $baseUrlHeaderValue : '';
        $tokenHeader = is_string($tokenHeaderValue) ? $tokenHeaderValue : '';
        $sourceUrlHeader = is_string($sourceUrlHeaderValue) ? $sourceUrlHeaderValue : '';

        return new self(
            '' !== $baseUrlHeader ? rtrim($baseUrlHeader, '/') : rtrim($request->getSchemeAndHttpHost(), '/'),
            '' !== $tokenHeader ? $tokenHeader : $tokenValue,
            '' !== $sourceUrlHeader ? $sourceUrlHeader : $sourceUrlValue,
        );
    }

    /**
     * Builds a tokenized module asset URL.
     *
     * @param ModuleManifest $module the module manifest
     * @param string         $path   the module asset path
     *
     * @return string the asset URL
     */
    public function moduleAssetUrl(ModuleManifest $module, string $path): string
    {
        return $this->tokenizedUrl(sprintf(
            '/module/%s/assets/%s',
            rawurlencode($module->id),
            ltrim($path, '/'),
        ));
    }

    /**
     * Builds a tokenized local service URL.
     *
     * @param string                $path       the local service path
     * @param array<string, string> $queryItems extra query items
     *
     * @return string the tokenized URL
     */
    public function tokenizedUrl(string $path, array $queryItems = []): string
    {
        $queryItems['token'] = $this->token;
        $queryString = http_build_query($queryItems, '', '&', PHP_QUERY_RFC3986);

        return $this->baseUrl.'/'.ltrim($path, '/').('' === $queryString ? '' : '?'.$queryString);
    }
}
