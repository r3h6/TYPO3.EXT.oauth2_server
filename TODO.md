# TODO

- 2026-12-19: Exclude development files (`.claude`, `.ddev`, `AGENTS.md`, `CLAUDE.md`, `TODO.md`, `Build`, `config`) from release archives; `.gitattributes` and the TER packaging still ship some of them. Found while preparing release 2.1.0.
- 2026-12-20: Show plain text scope descriptions on the consent page; `Show.html` uses the description as translation key and falls back to the identifier, although the documentation uses plain text. Found while testing the consent flow.
- 2026-12-26: Use the `AccessTokenRepositoryInterface` service for the consent check too; `AuthorizationController` injects the concrete `AccessTokenRepository`, so a replaced interface service is ignored there. Found while moving the Bridge classes.
- 2026-12-26: Respond with HTTP 200 when an invalid token is revoked, as RFC 7009 section 2.2 requires; `RevokeController` returns an error instead. Found while listing the OAuth2 features in the Readme.
