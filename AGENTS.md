# Kama Click Counter

Counts clicks on any link across the entire site. Creates a beautiful file download block in post content using the shortcode `[download url="any file URL"]`. Includes a widget for top clicks/downloads.

## Additional instructions

Read these when they apply to the task:

- [AGENTS/tests.md](AGENTS/tests.md)

## Structure

- `src/Plugin.php` — plugin and service initialization.


## Coding conventions
- Evaluate suggested changes against the purpose and responsibilities of the existing code before agreeing or implementing them. If a suggestion is questionable, explain why and propose a suitable alternative; follow the user's decision after discussing the tradeoff.
- Prefer WordPress native APIs for hooks, options, metadata, queries, and HTTP where applicable.
- For JavaScript that does not require OOP/classes, use an IIFE module with top-down organization: keep the entry point and high-level flow at the top, and place the implementation details in named functions below. A `DOMContentLoaded` callback can also serve as the module scope when waiting for the DOM makes execution more reliable.
- Prioritize simple, readable code for the required behavior and common, realistic use cases.
- Prefer truthy/falsy checks such as `if( ! $value )` over strict comparisons such as `if( '' === $value )` whenever the required behavior allows it. Use strict comparisons only when distinguishing values such as `''`, `'0'`, `0`, `false`, and `null` actually matters to the logic; do not add type strictness for its own sake.
- Never use PHP's alternative control-structure syntax with colons (`if:`, `foreach:`, and similar). Always use braces.
- Do not add checks, fallback branches, abstractions, or compatibility code "just in case". Trust established internal contracts instead of repeatedly validating the same data.
- Leave rare, non-standard, hypothetical edge cases unsupported unless the task explicitly requires them or there is evidence they occur. Add handling when a concrete need arises, not in anticipation of every possible failure.
- Keep essential validation at external input boundaries and checks needed for authorization, security, or preventing data loss. This is not a reason to add speculative defensive code elsewhere.
- Keep `WP_Error` codes short; explain the failure in the message.
- Do not declare classes `final` unless the task explicitly says that inheritance must be prohibited.
- Add concise comments only where logic is dificult or non-obvious.
- Selectors used only to connect markup with JavaScript must use `snake_case`, end in `_js`, and must not be used as CSS selectors. Use separate classes for styling.
- Do not use Ajax-Simply: Kama Click Counter is a public plugin and must not depend on that separate plugin. Use standard WordPress AJAX handlers and `fetch` for AJAX requests.



## Redirect policy

- Redirect approval checks the domain independently of the URL port. Do not restrict ports in redirect validation or domain review.

## Other notes
- The project runs on PHP `>=7.4`. Use modern PHP features where project compatibility does not limit their use.
