<?php

declare(strict_types=1);

namespace BabelForge\BabelChromeViewerKit\Tests;

use BabelForge\BabelChromeViewerKit\Controller\AbstractViewerController;
use BabelForge\BabelChromeViewerKit\OpenWithViewFactory;
use BabelForge\BabelChromeViewerKit\ViewerKitPaths;
use BabelForge\BabelChromeViewerKit\ViewerSource;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Verifies shared viewer kit Symfony components.
 */
final class ViewerKitTest extends TestCase
{
    /**
     * Ensures the shared Twig header renders Open With controls for local sources.
     */
    public function testHeaderTemplateIncludesOpenWithControls(): void
    {
        $twig = $this->twig();
        $factory = new OpenWithViewFactory();
        $html = $twig->render('@BabelChromeViewerKit/header.html.twig', [
            'title' => 'example.md',
            'openWith' => $factory->create('source-1', '/tmp/example.md', true),
        ]);

        self::assertStringContainsString('data-open-with', $html);
        self::assertStringContainsString('data-extension="md"', $html);
        self::assertStringContainsString('example.md', $html);
    }

    /**
     * Ensures the abstract controller can render shared error pages.
     */
    public function testAbstractControllerRendersErrorResponse(): void
    {
        $controller = new class($this->twig()) extends AbstractViewerController {
            /**
             * Renders a test response.
             *
             * @param Request $request the current request
             *
             * @return Response the rendered response
             */
            public function render(Request $request): Response
            {
                return $this->errorResponse('Error', 'Heading', 'Message', 'Detail', Response::HTTP_BAD_REQUEST, 'body{}');
            }

            /**
             * Loads a test viewer source.
             *
             * @param Request $request the current request
             *
             * @return ViewerSource|null the loaded source
             */
            protected function loadSource(Request $request): ?ViewerSource
            {
                return null;
            }

            /**
             * Renders the test view model.
             *
             * @param ViewerSource $source  the loaded source
             * @param Request      $request the current request
             *
             * @return object the rendered view model
             */
            protected function renderView(ViewerSource $source, Request $request): object
            {
                return new \stdClass();
            }

            /**
             * Returns the test template name.
             *
             * @return string the template name
             */
            protected function templateName(): string
            {
                return '@BabelChromeViewerKit/header.html.twig';
            }
        };

        $response = $controller->render(Request::create('/render'));

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        self::assertStringContainsString('Heading', (string) $response->getContent());
        self::assertStringContainsString('body{}', (string) $response->getContent());
    }

    /**
     * Creates the Twig environment used by tests.
     *
     * @return Environment the Twig environment
     */
    private function twig(): Environment
    {
        $loader = new FilesystemLoader();
        $loader->addPath(ViewerKitPaths::templatesDirectory(), 'BabelChromeViewerKit');

        return new Environment($loader);
    }
}
