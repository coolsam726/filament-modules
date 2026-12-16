# Security Policy

If you discover a security vulnerability in this package, **do not** use the public issue tracker.

Email **maosa.sam@gmail.com** with:

- A clear description of the issue and impact
- Steps to reproduce (PoC if possible)
- Affected package version / branch (e.g. `5.x`)
- Any suggested fix, if you have one

Please allow reasonable time for a fix and coordinated disclosure before posting publicly.

## Soft module access

The optional `filament-modules.access` feature is a soft allowlist (UI / `canAccess` / launcher). Globally enabled modules still boot. It is not a substitute for disabling a module or for app-level authorization on sensitive operations.
