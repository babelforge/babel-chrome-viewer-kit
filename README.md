# BabelChrome Viewer Kit

`babelforge/babel-chrome-viewer-kit` is a small Symfony-friendly library shared by BabelChrome viewer modules.

It provides source metadata, shared Twig templates, shared viewer header markup, and frontend behavior for the `Open with` control.

## Documentation

Public documentation starts at [doc/README.md](doc/README.md).

## Quality

```bash
composer qa
```

The package provides:

- `ViewerSource`, a framework-neutral source descriptor;
- `OpenWithView` and `OpenWithViewFactory` for the shared Open With control;
- Twig templates under the `BabelChromeViewerKit` namespace;
- AssetMapper-ready assets under `assets/babel-chrome-viewer-kit`.

Viewer modules keep their document-specific rendering logic, but reuse this package for the shared header, local file opening controls, error templates, and viewer assets.
