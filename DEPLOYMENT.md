# Zuitzero deployment / PE-04

Approved design V4.1 The Grand Finale, PE-03 Build 005. The nine original package files are preserved byte-for-byte. Legacy css/ and js/ remain in Git history/tree but are not shipped. Node 22; no npm dependencies.

## Build
`npm run build` produces `public/` from an explicit allowlist. It checks executable inline JS syntax and CSP hashes. `ZUITZERO_PREVIEW=1 npm run build` adds X-Robots-Tag: noindex to all staging responses. README.txt is not published. Noindex is not access control.

## Cloudflare preproduction (manual, separately approved)
Keep existing Workers Static Assets configuration in wrangler.jsonc. Authenticate Wrangler using your own account. Use a separate worker named zuitzero-corporate-staging, no custom domains or routes, and restrict access if required. From the feature branch run `ZUITZERO_PREVIEW=1 npm run build`, then `npx wrangler deploy --name zuitzero-corporate-staging`. This publishes a staging worker; do not execute until approved. Check actual workers.dev URL and HTTPS response headers, noindex, assets, mobile/desktop, keyboard, reduced motion, contact links, console/CSP and Lighthouse. CSP is report-only without a reporting endpoint; inspect browser console. Do not merge or attach zuitzero.com before review. No staging has been deployed by PE-04.

## Production gate
After approval, merge via PR, rebuild WITHOUT ZUITZERO_PREVIEW, verify no noindex on the intended domain, deploy production worker with explicit approval, attach domain through dashboard only after auditing existing DNS. Preserve MX, SPF, DKIM, DMARC and Workspace verification; do not change mail or nameservers. Validate HTTPS, redirects, 404s, canonical, robots, sitemap, social previews and email. Keep previous commit for rollback. Do not deploy Vantara app or change its repository.

Docs: https://developers.cloudflare.com/workers/static-assets/ and https://developers.cloudflare.com/workers/static-assets/headers/.
