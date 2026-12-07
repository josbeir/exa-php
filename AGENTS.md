# Exa PHP SDK development guidelines

## Compatibility

- Target PHP 8.4 and later. Use `declare(strict_types=1)` in PHP source and tests.
- Before changing an endpoint, check the matching Exa API reference and the PHP SDK's existing behavior. Consult Exa's JavaScript SDK for examples where useful. Document and test changes to the PHP SDK's public behavior. [Exa documentation index](https://exa.ai/docs/llms.txt), [JavaScript SDK](https://github.com/exa-labs/exa-js)
- Treat public method signatures, named argument names, response properties, and exception types as part of the SDK contract.

## Directories and namespaces

- Map `Exa\` to `src/` and `Exa\Tests\` to `tests/` through Composer PSR-4 autoloading. Register the test namespace under `autoload-dev`. Match namespace segments and class names to directory and file casing.
- Prefix new abstract classes with `Abstract` and give new interfaces and traits the `Interface` and `Trait` suffixes. [PHP-FIG naming conventions](https://www.php-fig.org/bylaws/psr-naming-conventions/)
- Group source by feature. Keep each feature’s client, options, results, and resource classes together. Give Search Monitors their own `Monitors` namespace and put Agent Monitors under `Agent\Monitors`. Keep the main `Exa` client at the namespace root.
- Put HTTP integration code under `Transport`. Keep provider-specific tool code under `Tools\OpenAI` or `Tools\Anthropic`. Add other subnamespaces when they identify a distinct responsibility with related files.
- Mirror source feature namespaces within each test suite. For example, `src/Agent/RunsClient.php` can have a contract test at `tests/Contract/Agent/RunsClientTest.php`.

```text
src/
  Exa.php
  Search/
  Contents/
  Answer/
  Agent/
    Monitors/
  Monitors/
  Tools/
  Transport/
tests/
  Unit/
  Contract/
  Integration/
  Fixture/
  Support/
docs/
```

- Store JSON responses, SSE transcripts, and other test data in `tests/Fixture/<Feature>/`. Name each file for the behavior it represents, such as `Search/stream-error-after-citations.sse`. Use synthetic or sanitized data. Put reusable fakes, clocks, and local server helpers in `tests/Support/`.

## Implementation

- Preserve the difference between omitted fields, explicit `null`, `false`, `{}`, and `[]` when the wire format distinguishes them.
- Use PSR-7 messages, PSR-17 factories, and PSR-18 for ordinary HTTP calls. Accept explicit client and factory instances and discover installed implementations as a fallback. Keep concrete clients in application examples and development dependencies. Keep incremental streaming and cancellation in the streaming adapter contract.
- Prefer composition for customization, such as injecting an HTTP client or implementing the streaming adapter interface. Where subclassing is a supported extension point, document and test the protected hooks as part of the SDK contract. Keep internal state and helpers private. [PHP visibility](https://www.php.net/manual/en/language.oop5.visibility.php)
- Decide class finality individually. Use `final` for an internal implementation or when overriding would undermine a public type’s documented guarantees. Keep classes and methods extensible where subclassing is supported. [PHP final keyword](https://www.php.net/manual/en/language.oop5.final.php)

## Modern PHP

- Prefer backed enums for closed sets of API values. Use the exact wire values as backing values and convert them at the serialization boundary. Keep open-ended response fields, such as warning codes, as strings so new values survive decoding. [PHP backed enums](https://www.php.net/manual/en/language.enumerations.backed.php)
- Prefer native types on parameters, returns, and properties. Use `readonly` for immutable options and results, with constructor promotion and named arguments where they clarify usage. Use immutable types for nested values when the object promises immutability.
- Use `private(set)` for externally readable state that only the declaring class may update, such as a cancellation flag. PHP makes these properties final, so use `protected(set)` when subclass writes are part of the documented contract. [PHP asymmetric visibility](https://www.php.net/manual/en/language.oop5.visibility.php)
- Use property hooks for cheap, side-effect-free derived values or local validation. Keep network I/O in explicit methods. [PHP property hooks](https://www.php.net/manual/en/language.oop5.property-hooks.php)
- Use generators for lazy pagination and SSE delivery. Give consumers an explicit way to close streams early. A custom adapter may use Fibers with an event loop and nonblocking I/O. [PHP Fibers](https://www.php.net/manual/en/language.fibers.php)
- Apply `#[\SensitiveParameter]` to parameters that receive API keys or other credentials so PHP redacts their values in stack traces. [PHP SensitiveParameter](https://www.php.net/manual/en/class.sensitiveparameter.php)

## Tests and checks

- Before handing off a change, run the CI quality checks, PHP test matrix, and coverage gate locally wherever available. Fix failures in scope and rerun the gates. Report any gate that could not be verified and confirm GitHub Actions is green when CI has run for the change.
- Use PHPUnit unit tests for focused behavior, contract tests for request and response mapping, and local integration tests for real HTTP and streaming behavior. Keep the default suite independent of Exa credentials and external services.
- Run `mago fmt --check`, `mago lint`, and `mago analyze` on source and tests. Configure Mago for PHP 8.4 and require zero diagnostics without a baseline.
- Run `composer rector:check` to preview Rector's PHP 8.4 and code-quality rules for `src/` and `tests/`. CI runs the same dry run through `composer check` on PHP 8.4. Use `composer rector` to apply the rules, then review the diff for public API and behavior changes before running the quality checks and tests.
- Run PHPUnit on PHP 8.4, 8.5, and 8.6. Require at least **95.0% line coverage** across all of `src/`, including files the tests never load. Report branch coverage and explicitly test stream cleanup, cancellation, timeouts, and error handling.

## Documentation

- Keep the root README short and use `docs/README.md` as the guide index. Follow Exa’s direct, task-oriented style. Lead with the task and show a small, runnable PHP example. Describe this SDK as a community PHP port. [Exa SDK Quickstart](https://exa.ai/docs/sdks/quickstart)
- Link to the official endpoint or concept page for API fields, limits, and server defaults. Explain PHP-specific behavior locally. Link to a relevant official SDK example when it provides context for a feature without a dedicated Exa page.
- Use multiline PHPDoc with `/**` and `*/` on their own lines, even for one-sentence blocks and inline type annotations. For methods and functions, add PHPDoc when it explains behavior or types beyond the signature. Explain units, defaults, return values, and exceptions where relevant. Keep type annotations for generic types, list items, and array shapes even when they need no prose. Mark internal symbols `@internal`.
- Document public classes, interfaces, enums, and option and result properties. Mago checks PHPDoc syntax and requires blocks on classes, interfaces, and enums in SDK source. The project linter rule checks the multiline layout wherever PHPDoc is present. Review descriptions for accuracy and completeness.
- Update documentation and examples in the same change as the public behavior. Check internal Markdown links and PHP example syntax in CI. Run the quickstart and streaming examples against fixtures.
- Build the VitePress site with `npm --prefix docs ci` and `npm --prefix docs run build`. Keep guides task-oriented, with short sections and examples that show one task at a time. Add new guides to the sidebar and keep the docs build free of broken links.
