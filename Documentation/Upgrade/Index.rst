..  include:: /Includes.rst.txt

.. _upgrade:

=======
Upgrade
=======


Upgrade from 2.x to 3.0
=======================

TYPO3 v14 is now supported, next to v12 and v13.
Run the upgrade wizards and flush all caches after the update.


Breaking changes
----------------


Extbase has been removed
~~~~~~~~~~~~~~~~~~~~~~~~

Clients, users and tokens are now read and stored without Extbase. The database tables are unchanged.

*   The repositories no longer extend the Extbase repository.
    Methods like :php:`findOneBy()` are not available anymore.
*   The token classes in :php:`R3H6\Oauth2Server\Domain\Bridge` have been moved. They replace the Extbase classes
    of the same name, so code which used those must be adapted to the new methods:

    *   :php:`AccessToken`, :php:`AuthCode` and :php:`RefreshToken` are now in
        :php:`R3H6\Oauth2Server\Domain\Model`.
    *   :php:`AccessTokenRepository`, :php:`AuthCodeRepository` and :php:`RefreshTokenRepository` are now in
        :php:`R3H6\Oauth2Server\Domain\Repository`.
*   The models :php:`FrontendUser` and :php:`FrontendUserGroup` have been removed.
    The model :php:`User` only provides the identifier of the user.
*   The models :php:`Client` and :php:`Scope` no longer extend Extbase classes.


Listener for League events
~~~~~~~~~~~~~~~~~~~~~~~~~~

The class :php:`R3H6\Oauth2Server\Domain\Bridge\RequestEvent`, which forwards the events of the League library
to TYPO3, is now :php:`R3H6\Oauth2Server\EventListener\ForwardLeagueEvents`. The forwarded events are unchanged.


Consent form
~~~~~~~~~~~~

The consent form is now rendered by a :typoscript:`FLUIDTEMPLATE` instead of an Extbase plugin.
Existing content elements keep working. Custom templates must be adapted:

*   Configure the template paths in the content element instead of :typoscript:`plugin.tx_oauth2server.view`:

    ..  code-block:: typoscript

        tt_content.oauth2server_consent.20.10 {
            templateRootPaths.10 = EXT:my_extension/Resources/Private/Templates/
            layoutRootPaths.10 = EXT:my_extension/Resources/Private/Layouts/
            partialRootPaths.10 = EXT:my_extension/Resources/Private/Partials/
        }

*   Replace :html:`<f:form>` with a plain form, which posts the request token to :html:`{authorizeUri}`:

    ..  code-block:: html

        <form action="{authorizeUri}" method="post">
            <input type="hidden" name="{requestToken.name}" value="{requestToken.value}">
            ...
        </form>

*   Set the argument :html:`extensionName="Oauth2Server"` for :html:`<f:translate>`.
*   The variable :html:`{configuration}` has been removed.


Controllers of resource routes
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

The middleware no longer adds an empty :php:`frontend.typoscript` attribute to the request
and no longer sets :php:`$GLOBALS['TYPO3_REQUEST']`.
Controllers which are configured in a resource route and use Extbase must prepare the request on their own.
Routes without a controller are not affected.


Grant types are enforced
~~~~~~~~~~~~~~~~~~~~~~~~

The grant types of a client are now also checked for public clients and for authorization requests.
Refresh tokens are only issued to clients with the grant type **Refresh token**.

The upgrade wizard :guilabel:`OAuth2 Server: Allow public clients to refresh their tokens` adds this grant type to
public clients which use the grant type authorization code or password.
Check the grant types of all other clients.


Route prefix
~~~~~~~~~~~~

The option :confval:`routePrefix <oauth2-routePrefix>` was ignored by the authorization server,
which was always available under :txt:`/oauth2`. Check your configuration if you have changed this option.


Further changes
---------------

*   Users must now give their consent if a client requests more scopes than its valid access token covers.
*   The consent check uses the service :php:`AccessTokenRepositoryInterface`. If you have replaced it with a class
    which does not extend :php:`AccessTokenRepository`, existing access tokens no longer skip the consent.
*   The signature of access tokens is verified before they are revoked.
*   The parameter :txt:`token_type_hint` of revocation requests is ignored, because the type of the token is detected.
*   The revocation of an invalid token is answered with the HTTP status 200 instead of an error.
*   Passwords and client secrets are checked with the algorithm of their hash, not only with the current default.
*   An unknown client results in the OAuth error :txt:`invalid_client` instead of an internal server error.
*   The server publishes its endpoints, grant types and scopes under :txt:`/.well-known/oauth-authorization-server`.
    A resource route with the same path is no longer reached. See section ":ref:`discovery`".
*   Authorization responses contain the additional parameter :txt:`iss`. Clients must ignore it if they do not know it.
    See section ":ref:`issuerIdentification`".


Upgrade from 2.1 to 2.2
=======================

There are no breaking changes, but check the following point:

*   Clients without the option **Confidential** can now revoke their tokens without a client secret.
    This option is disabled by default, so enable it for all clients that must authenticate with their secret.
    See section ":ref:`tokenRevocation`".


Upgrade from 2.0 to 2.1
=======================

There are no breaking changes, but check the following points:

*   The minimum TYPO3 versions are now 12.4.33 and 13.4.14.
*   Values like :yaml:`false` and :yaml:`0` now override the default configuration.
    They were ignored before, so check your extension configuration and site settings for such values.
    Empty strings are still ignored.
*   The new option :confval:`allowAnonymousResourceRequests <oauth2-allowAnonymousResourceRequests>`
    is disabled by default. Requests to resource routes without a valid access token are still denied.


Upgrade from 1.x to 2.x
=======================


Breaking changes
----------------


Library updates
~~~~~~~~~~~~~~~

The library ``league/oauth2-server`` has been updated to version ``9.*``.


Resource routes
~~~~~~~~~~~~~~~

The configuration and registration of resource routes has changed.
Configuration is now done in YAML files. See section ":ref:`resourceRoutes`".


Simplified middleware stack
~~~~~~~~~~~~~~~~~~~~~~~~~~~

The middleware stack has been simplified. The middleware stack is now:

#. ...
#. :txt:`r3h6/oauth2-server/initializer`
#. ...
#. :txt:`typo3/cms-frontend/authentication`
#. ...
#. :txt:`r3h6/oauth2-server/dispatcher`
#. ...


Removed class ExtbaseGuard
~~~~~~~~~~~~~~~~~~~~~~~~~~

Check the attributes on the request object instead.


Deprecations
------------

Configuration in site `config.yaml` under the key `oauth2` is condsidered deprecated.
Use site `settings.yaml` instead under the key `oauth2_server`.
