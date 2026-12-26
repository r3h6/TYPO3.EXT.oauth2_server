..  include:: /Includes.rst.txt

..  _developer:

==============
For Developers
==============

..  _psr14:

PSR-14 Events
==============

* **r3h6/oauth2-server:**
    * BeforeAssembleAuthorizationServerEvent
    * FinalizeScopesEvent
    * ModifyAuthenticationRedirectEvent
    * ModifyAuthorizationServerRoutesEvent
    * ModifyConsentRedirectEvent
    * ModifyResourceServerRoutesEvent
* **league/oauth2-server:**
    * `RequestEvent <https://oauth2.thephpleague.com/authorization-server/events/>`__

..  _tokenRevocation:

Token revocation
================

Clients revoke their access and refresh tokens with a POST request to :txt:`/oauth2/revoke`,
see `RFC 7009 <https://datatracker.ietf.org/doc/html/rfc7009>`__.
A client can only revoke tokens that were issued to it.
Invalid tokens, for example malformed ones, are also answered with the HTTP status 200.

*   **Confidential clients** authenticate with their client ID and secret,
    either with HTTP Basic authentication or with the parameters :txt:`client_id` and :txt:`client_secret`.
*   **Public clients**, for example apps using PKCE, have no secret and only send their :txt:`client_id`.

..  code-block:: none

    POST /oauth2/revoke
    Content-Type: application/x-www-form-urlencoded

    token=<token>&client_id=<client id>
