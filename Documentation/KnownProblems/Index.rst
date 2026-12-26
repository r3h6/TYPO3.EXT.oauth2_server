..  include:: /Includes.rst.txt

..  _known-problems:

==============
Known problems
==============

Apache + CGI (PHP-FPM)
======================

Note that depending on the webserver and PHP integration therein you might need some additional configuration.

Specifically Apache + CGI (PHP-FPM) needs additional vhost/htaccess configuration in order to have proper authorization header handling.

..  code-block:: plaintext

    SetEnvIfNoCase ^Authorization$ "(.+)" HTTP_AUTHORIZATION=$1

See also: https://symfony.com/doc/current/setup/web_server_configuration.html#using-mod-proxy-fcgi-with-apache-2-4


Discovery is blocked by the webserver
=====================================

Some webserver configurations deny all paths starting with a dot, for example with :code:`location ~ /\.` in nginx.
Allow :txt:`/.well-known/oauth-authorization-server` and pass it on to TYPO3 to make the :ref:`discovery <discovery>` work.
