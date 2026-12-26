# TODO

- 2026-12-19: Exclude development files (`.claude`, `.ddev`, `AGENTS.md`, `CLAUDE.md`, `TODO.md`, `Build`, `config`) from release archives; `.gitattributes` and the TER packaging still ship some of them. Found while preparing release 2.1.0.
- 2026-12-20: Show plain text scope descriptions on the consent page; `Show.html` uses the description as translation key and falls back to the identifier, although the documentation uses plain text. Found while testing the consent flow.
- 2026-12-26: Use the `AccessTokenRepositoryInterface` service for the consent check too; `AuthorizationController` injects the concrete `AccessTokenRepository`, so a replaced interface service is ignored there. Found while moving the Bridge classes.
- 2026-12-26: Send errors of the implicit grant in a well-formed fragment; `ExceptionHandlingTrait` does not tell the League library to use the fragment, so the redirect ends with `#state=<state>?error=...` and the client reads a wrong state. Found while adding the issuer to authorization responses.
