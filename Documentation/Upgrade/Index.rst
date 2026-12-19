..  include:: /Includes.rst.txt

.. _upgrade:

=======
Upgrade
=======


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
