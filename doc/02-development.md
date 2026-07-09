# Development

Navigation: [Previous: Usage](01-usage.md) | [README](README.md) | [Next: Runtime Contract](03-runtime-contract.md)

The kit is a Composer library. Viewer modules require it through the GitHub VCS repository and Symfony Flex recipe.

Frontend source lives in:

```text
assets/babel-chrome-viewer-kit/
```

Templates live in:

```text
templates/
```

Run quality checks with:

```bash
composer qa
```

After changing the kit, push the repository before running `composer update babelforge/babel-chrome-viewer-kit` inside each viewer module.

Navigation: [Previous: Usage](01-usage.md) | [README](README.md) | [Next: Runtime Contract](03-runtime-contract.md)
