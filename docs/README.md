# Use Exa from PHP

Use this community SDK to call Exa from a PHP 8.4+ application. The behavior reference is [exa-js 2.30.0](https://github.com/exa-labs/exa-js/tree/v2.30.0).

- [Quickstart](quickstart.md) gets you from an API key to the first result.
- [Search](search.md) finds web pages and returns excerpts or structured output.
- [Contents](contents.md) extracts content from URLs you already have.
- [Answer](answer.md) returns an answer backed by web citations.
- [Agent](agent.md) runs deeper research and returns structured output.
- [Monitors](monitors.md) covers scheduled searches and beta Agent Monitors.
- [Tool helpers](tools.md) connects Exa to OpenAI, Anthropic, or your own tool runner.
- [Transport](transport.md) covers streaming, request options, pagination, and errors.

## JavaScript compatibility

The PHP SDK follows the pinned endpoints and response formats for the features above. The calling application supplies credentials and any base URL override. PHP exposes a separate streaming method for starting an Agent run, and accessing Agent Monitors adds the required beta header. The PHP raw request method returns a buffered PSR-7 response. [Upstream client reference](https://github.com/exa-labs/exa-js/tree/v2.30.0)
