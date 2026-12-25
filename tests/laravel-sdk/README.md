# Isolated maintained Laravel MCP package test

PHP 8.4, Composer 2, Python and Node.js required. Install the locked official JS client with `cd tests/sdk && npm ci` first. From repository root, execute `tests/laravel-sdk/run.sh` with PHP 8.4 and Composer on PATH. This builds a throwaway Laravel app, installs the exact framework and MCP/Passport package versions tested, and uses a random loopback port and random bearer token with the official MCP client. Fixture is **not production code**. It does not validate OAuth, resource binding, client revocation or tenancy; no hosted deployment.
