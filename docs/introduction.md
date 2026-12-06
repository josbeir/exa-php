# Introduction

Exa PHP SDK is a community-maintained SDK for the Exa API. The project aims for feature parity with Exa’s official JavaScript SDK across API endpoints and SDK helpers. In PHP, you work with typed option and response objects and use iterators to read streams or paginated results. [Official JavaScript SDK](https://github.com/exa-labs/exa-js)

## What you can do

- **Search the web and read pages.** Find relevant URLs, pull query-relevant highlights, or extract text and summaries from pages you already know. [Search](search.md) · [Contents](contents.md)
- **Get answers with citations.** Ask a question and receive a response grounded in web sources. Stream Search or Answer updates as they arrive. [Answer](answer.md) · [Streaming](streaming.md)
- **Run research and track changes.** Use Exa Agent for multi-step research, schedule recurring searches, or track specific fields for known entities with Agent Monitors (beta). [Agent](agent.md) · [Monitors](monitors.md)
- **Give a model access to Exa.** Build search and page contents tools for OpenAI Chat Completions, OpenAI Responses, Anthropic Messages, or your own tool runner. [Tool calling](tools.md)
- **Configure HTTP and concurrency.** Set deadlines, add cancellation, or supply a client or streaming adapter for your runtime, including AMPHP and Swoole. [HTTP and pagination](transport.md) · [Async I/O](async.md)

## Get started

You need PHP 8.4 or later, Composer, and an Exa API key. The quickstart shows how to install the package, pass your key to the client, and print results from your first search. [Quickstart](quickstart.md)

For service behavior, supported request fields, and limits, see the [Exa API documentation](https://exa.ai/docs).
