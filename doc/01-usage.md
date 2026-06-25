# Usage

Navigation: [README](README.md) | [Next: Development](02-development.md)

Viewer modules use the kit to render a consistent header and expose local file actions.

The main concepts are:

- `ViewerSource`, a framework-neutral source descriptor;
- `OpenWithView`, a view model for the application selector;
- `OpenWithViewFactory`, a factory that creates selector metadata from source and request data;
- shared Twig templates for headers and errors.

The frontend calls BabelChrome internal endpoints with the current local service token. When an `Open with` preference changes, it sends an opaque `supports: file-viewer` message and synchronizes compatible viewer tabs.

Navigation: [README](README.md) | [Next: Development](02-development.md)
