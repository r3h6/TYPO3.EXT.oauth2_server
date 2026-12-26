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
    * ModifyAuthorizationServerMetadataEvent
    * ModifyAuthorizationServerRoutesEvent
    * ModifyConsentRedirectEvent
    * ModifyResourceServerRoutesEvent
* **league/oauth2-server:**
    * `RequestEvent <https://oauth2.thephpleague.com/authorization-server/events/>`__

..  _discovery:

Discovery
=========

Clients can read the endpoints and capabilities of the server from :txt:`/.well-known/oauth-authorization-server`,
see `RFC 8414 <https://datatracker.ietf.org/doc/html/rfc8414>`__.
They only need to know the issuer, which is the scheme and host of the server, for example :txt:`https://example.com`.
The path does not depend on the option :confval:`routePrefix <oauth2-routePrefix>`.

The metadata is public and is created from the configuration:

*   The identifiers of all configured :confval:`scopes <oauth2-scopes>` are listed.
*   Only grant types which are still enabled after the :php:`BeforeAssembleAuthorizationServerEvent` are listed.
    This event is therefore also dispatched for metadata requests.
*   Only the PKCE method :txt:`S256` is listed, although :txt:`plain` is accepted too.

Use the :php:`ModifyAuthorizationServerMetadataEvent` to add, change or remove fields:

..  code-block:: php

    public function __invoke(ModifyAuthorizationServerMetadataEvent $event): void
    {
        $metadata = $event->getMetadata();
        $metadata['service_documentation'] = $event->getIssuer() . '/api-docs';
        $event->setMetadata($metadata);
    }

Do not change the field :txt:`issuer`, because it must match the :ref:`issuer of the authorization response <issuerIdentification>`.

..  _issuerIdentification:

Issuer identification
=====================

Every authorization response contains the parameter :txt:`iss` with the issuer of the server,
see `RFC 9207 <https://datatracker.ietf.org/doc/html/rfc9207>`__. This includes error responses.
Clients which use several authorization servers compare it with the :txt:`issuer` of the :ref:`metadata <discovery>`
to detect responses from the wrong server.

..  code-block:: none

    https://client.example.org/callback?code=<code>&state=<state>&iss=https%3A%2F%2Fexample.com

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
