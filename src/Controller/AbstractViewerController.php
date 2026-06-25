<?php

declare(strict_types=1);

namespace BabelForge\BabelChromeViewerKit\Controller;

use BabelForge\BabelChromeViewerKit\ViewerSource;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/**
 * Provides the common Symfony controller foundation for BabelChrome viewer modules.
 */
abstract class AbstractViewerController
{
    /**
     * @param Environment $twig renders viewer templates
     */
    public function __construct(
        protected readonly Environment $twig,
    ) {
    }

    /**
     * Renders the default viewer route.
     *
     * @param Request $request the current HTTP request
     *
     * @return Response the viewer response
     */
    public function render(Request $request): Response
    {
        $source = $this->loadSource($request);
        if (null === $source) {
            return $this->sourceNotFoundResponse($request);
        }

        try {
            return $this->htmlResponse($this->templateName(), [
                'view' => $this->renderView($source, $request),
            ]);
        } catch (\Throwable $exception) {
            $response = $this->renderingFailureResponse($exception);
            if (null !== $response) {
                return $response;
            }

            throw $exception;
        }
    }

    /**
     * Loads the viewer source for the current request.
     *
     * @param Request $request the current HTTP request
     *
     * @return ViewerSource|null the loaded source when available
     */
    abstract protected function loadSource(Request $request): ?ViewerSource;

    /**
     * Renders the document-specific viewer model.
     *
     * @param ViewerSource $source  the loaded viewer source
     * @param Request      $request the current HTTP request
     *
     * @return object the document-specific view model
     */
    abstract protected function renderView(ViewerSource $source, Request $request): object;

    /**
     * Returns the Twig template used to render the viewer page.
     *
     * @return string the template name
     */
    abstract protected function templateName(): string;

    /**
     * Renders a successful HTML page.
     *
     * @param string               $template   the Twig template name
     * @param array<string, mixed> $parameters the Twig parameters
     *
     * @return Response the HTML response
     */
    protected function htmlResponse(string $template, array $parameters): Response
    {
        return new Response(
            $this->twig->render($template, $parameters),
            Response::HTTP_OK,
            ['Content-Type' => 'text/html; charset=utf-8'],
        );
    }

    /**
     * Renders a consistent viewer error page.
     *
     * @param string $title             the page title
     * @param string $heading           the visible heading
     * @param string $message           the visible message
     * @param string $detail            the technical detail
     * @param int    $statusCode        the HTTP status code
     * @param string $stylesheetContent the inline stylesheet content
     *
     * @return Response the rendered error response
     */
    protected function errorResponse(
        string $title,
        string $heading,
        string $message,
        string $detail,
        int $statusCode,
        string $stylesheetContent,
    ): Response {
        return new Response(
            $this->twig->render('@BabelChromeViewerKit/error.html.twig', [
                'title' => $title,
                'heading' => $heading,
                'message' => $message,
                'detail' => $detail,
                'stylesheetContent' => $stylesheetContent,
            ]),
            $statusCode,
            ['Content-Type' => 'text/html; charset=utf-8'],
        );
    }

    /**
     * Renders the source-not-found response.
     *
     * @param Request $request the current HTTP request
     *
     * @return Response the source-not-found response
     */
    protected function sourceNotFoundResponse(Request $request): Response
    {
        return $this->errorResponse(
            $this->sourceNotFoundTitle(),
            $this->sourceNotFoundHeading(),
            $this->sourceNotFoundMessage(),
            $this->sourceDescription($request),
            Response::HTTP_NOT_FOUND,
            $this->errorStylesheetContent(),
        );
    }

    /**
     * Converts a rendering failure into a response when the viewer supports it.
     *
     * @param \Throwable $exception the rendering failure
     *
     * @return Response|null the failure response, or null to rethrow
     */
    protected function renderingFailureResponse(\Throwable $exception): ?Response
    {
        return null;
    }

    /**
     * Returns the stylesheet content used by shared error pages.
     *
     * @return string the safe inline stylesheet content
     */
    protected function errorStylesheetContent(): string
    {
        return '';
    }

    /**
     * Returns the source-not-found page title.
     *
     * @return string the page title
     */
    protected function sourceNotFoundTitle(): string
    {
        return 'Unable to Load Viewer Source';
    }

    /**
     * Returns the source-not-found visible heading.
     *
     * @return string the visible heading
     */
    protected function sourceNotFoundHeading(): string
    {
        return 'Viewer source not found';
    }

    /**
     * Returns the source-not-found visible message.
     *
     * @return string the visible message
     */
    protected function sourceNotFoundMessage(): string
    {
        return 'The requested viewer source could not be loaded.';
    }

    /**
     * Returns a readable source description from a request.
     *
     * @param Request $request the current request
     *
     * @return string the source description
     */
    protected function sourceDescription(Request $request): string
    {
        $file = $request->query->get('file');
        if (is_string($file) && '' !== $file) {
            return $file;
        }

        $url = $request->query->get('url');
        if (is_string($url) && '' !== $url) {
            return $url;
        }

        $sourceId = $request->attributes->get('sourceId');
        if (is_string($sourceId) && '' !== $sourceId) {
            return 'Registered source: '.$sourceId;
        }

        return '';
    }
}
