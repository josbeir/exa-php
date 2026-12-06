# Run your first search

Install the package and create a key in the [Exa dashboard](https://dashboard.exa.ai/api-keys). The [README](../README.md) shows how to read the key and pass it to the client. The application owns that configuration.

Pass `ContentsOptions(highlights: true)` to return query-relevant excerpts. The [search example](examples/search.php) prints each result URL followed by its highlights. With your client in scope, run it with `(require "docs/examples/search.php")($exa);`. The [official SDK quickstart](https://exa.ai/docs/sdks/quickstart) describes the equivalent workflow for Exa's official SDKs.

Use [Contents](contents.md) to fetch known URLs and [Answer](answer.md) for a cited response.
