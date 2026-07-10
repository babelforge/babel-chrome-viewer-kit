# Runtime Contract

Navigation: [Previous: Development](02-development.md) | [README](README.md)

Viewer modules can run as independent `process-web` applications. In that mode, they must not rely on classes from the BabelChrome Browser app or from any browser-bundled PHP host.

The kit therefore provides the minimal runtime contract under the namespace already used by existing viewers:

- `BabelForge\BabelChrome\LocalViewer\DocumentSource`
- `BabelForge\BabelChrome\LocalViewer\Module\BabelChromeModuleInterface`
- `BabelForge\BabelChrome\LocalViewer\Module\ModuleManifest`
- `BabelForge\BabelChrome\LocalViewer\Module\ModuleRequest`
- `BabelForge\BabelChrome\LocalViewer\Module\ModuleRuntimeContext`
- `BabelForge\BabelChrome\LocalViewer\Service\SourceLoader`
- `BabelForge\BabelChrome\LocalViewer\Service\SourceRegistry`

`ModuleRuntimeContext::fromRequest()` reads BabelChrome proxy headers when present:

- `X-BabelChrome-Local-Service-Base-Url`
- `X-BabelChrome-Local-Service-Token`
- `X-BabelChrome-Source-Url`

`SourceLoader` supports:

- registered source IDs via request attributes;
- local files via `file`;
- remote HTTP(S) documents via `url`.

This keeps PHP viewer modules autonomous while preserving the current module source API.

Navigation: [Previous: Development](02-development.md) | [README](README.md)
