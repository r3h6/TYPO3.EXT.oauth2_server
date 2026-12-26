# TYPO3 OAuth2 Server

OAuth2 server for TYPO3 based on [PHP League's OAuth2 Server](https://oauth2.thephpleague.com/).

- [TER (https://extensions.typo3.org/extension/oauth2_server)](https://extensions.typo3.org/extension/oauth2_server)
- [Documentation](https://docs.typo3.org/p/r3h6/oauth2-server/main/en-us/)

| Version | TYPO3 CMS | league/oauth2-server |
| --- | --- | --- |
| v3.* | 12.4 – 14.3 | 9.* |
| v2.* | 12.4 – 13.4 | 9.* |
| v1.* | 10.4 – 11.5 | 8.* |

## Features

✅ implemented, ❌ not implemented

### Grant types

- ✅ Authorization code
- ✅ Client credentials
- ✅ Refresh token, with rotation
- ✅ Implicit (legacy)
- ✅ Resource owner password credentials (legacy)
- ❌ Device authorization ([RFC 8628])

### Endpoints

- ✅ Authorization, with login and consent page
- ✅ Token
- ✅ Token revocation ([RFC 7009])
- ❌ Token introspection ([RFC 7662])
- ❌ Discovery: authorization server metadata ([RFC 8414])
- ❌ Protected resource metadata ([RFC 9728])
- ❌ Dynamic client registration ([RFC 7591])
- ❌ Pushed authorization requests ([RFC 9126])

### Clients and tokens

- ✅ Public and confidential clients
- ✅ Client authentication with ID and secret (HTTP Basic or request body)
- ✅ Scopes and grant types limited per client
- ✅ Bearer tokens in the `Authorization` header ([RFC 6750])
- ✅ Signed JWT access tokens ([RFC 7519])
- ❌ Standard JWT access token profile ([RFC 9068])

### Security and other extensions

- ✅ PKCE ([RFC 7636]), required for public clients by default
- ✅ Loopback redirect URIs with any port, for native apps ([RFC 8252])
- ❌ Client authentication with signed JWT ([RFC 7523])
- ❌ Mutual TLS ([RFC 8705])
- ❌ DPoP ([RFC 9449])
- ❌ Issuer identification ([RFC 9207])
- ❌ Resource indicators ([RFC 8707])
- ❌ Token exchange ([RFC 8693])
- ❌ Rich authorization requests ([RFC 9396])

OpenID Connect is provided by a separate extension.

## Credits

- [Marco Huber](https://marco-huber.de/) for handing over the extension key and sharing his ideas

[RFC 6750]: https://datatracker.ietf.org/doc/html/rfc6750
[RFC 7009]: https://datatracker.ietf.org/doc/html/rfc7009
[RFC 7519]: https://datatracker.ietf.org/doc/html/rfc7519
[RFC 7523]: https://datatracker.ietf.org/doc/html/rfc7523
[RFC 7591]: https://datatracker.ietf.org/doc/html/rfc7591
[RFC 7636]: https://datatracker.ietf.org/doc/html/rfc7636
[RFC 7662]: https://datatracker.ietf.org/doc/html/rfc7662
[RFC 8252]: https://datatracker.ietf.org/doc/html/rfc8252
[RFC 8414]: https://datatracker.ietf.org/doc/html/rfc8414
[RFC 8628]: https://datatracker.ietf.org/doc/html/rfc8628
[RFC 8693]: https://datatracker.ietf.org/doc/html/rfc8693
[RFC 8705]: https://datatracker.ietf.org/doc/html/rfc8705
[RFC 8707]: https://datatracker.ietf.org/doc/html/rfc8707
[RFC 9068]: https://datatracker.ietf.org/doc/html/rfc9068
[RFC 9126]: https://datatracker.ietf.org/doc/html/rfc9126
[RFC 9207]: https://datatracker.ietf.org/doc/html/rfc9207
[RFC 9396]: https://datatracker.ietf.org/doc/html/rfc9396
[RFC 9449]: https://datatracker.ietf.org/doc/html/rfc9449
[RFC 9728]: https://datatracker.ietf.org/doc/html/rfc9728
