# TODO

- 2026-12-19: Exclude development files (`.claude`, `.ddev`, `AGENTS.md`, `CLAUDE.md`, `TODO.md`, `Build`, `config`) from release archives; `.gitattributes` and the TER packaging still ship some of them. Found while preparing release 2.1.0.
- 2026-12-19: Verify the JWT signature in `TokenService::decodeAccessToken()`; revocation currently trusts the claims of unsigned or forged tokens. Found while working on #34.
