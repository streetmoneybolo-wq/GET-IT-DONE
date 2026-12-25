# Search discovery source snapshot

This branch preserves reviewed source matching the WordPress production files checked on December 25, 2026. It is a partial source snapshot and is not a complete deployable site or a deployment instruction. Source files depend on the existing WordPress installation, other plugins, configuration, provider credentials, scheduling, and WordPress.com hosting.

## Production file checksums

SHA-256 of local files when copied from their verified production-matching counterparts:

- `mu-plugins/sml-ai-referral-report.php`: `1ed8ebf2b814d2bb05261e3e1c17c4285e31c269eba0bd5ef989abb97bb3f262`
- `mu-plugins/sml-apple-search-site-health.php`: `1e4e7904c1f862651201f570c6e0ac2be7d1614e1e9096664b7045cf39616588`
- `mu-plugins/sml-applebot-policy.php`: `b6451c9900cc0ecbb4ca0ea87d8570dd18840b4c6852c0be97b32a750300f7db`
- `mu-plugins/sml-identity-schema-reconcile.php`: `afcaf02fac3949766d504eb1a1f9470689a1245ddb4b78eb49867bbcf9ae27c2`
- `mu-plugins/sml-indexing-recovery.php`: `f577e2f7d08685f8f7a3b8260a74f55b5b10084b6b00e4da3499ad5b22542c4e`
- `mu-plugins/sml-letter-discovery-health.php`: `2c17df49764b9a7ae0c2fc6c826d24b1d9225dc943a9b9f12742791f277a9532`
- `mu-plugins/sml-letter-discovery-lifecycle.php`: `33f5e75d133dcecc1ab2e0005bfb060172092176a8fbe350b1b59555876e29f9`
- `mu-plugins/sml-letter-paywall-safety.php`: `4fa313d7cea06a75aec9021c2e7327336556b659f672c1f63ae41ebc95e35a44`
- `mu-plugins/sml-search-index-sample.php`: `5e1b90a4787866e72372878320b3ec822841d748399b4caeb09d7961fd739372`
- `mu-plugins/sml-search-provider-health.php`: `497192ea9c25be8a9a9d2ddabf11fb7bb627399fcf8db484b0ccd865de4c6031`
- `mu-plugins/sml-sitemap-sample-health.php`: `b57a489df146c716996e67696200f0d1a16e2f7b38458c277ea6f4c06f3fb08a`
- `mu-plugins/sml-xhg-seo-fix.php`: `331e82fbc4a8fdaa1b5ce3a00e5b7709d5cc4214ddec7f3e7cea8f3d14e641bd`
- `plugins/sml-bing-research-hubs/sml-bing-research-hubs.php`: `27d4d5a127d290ba209ccf582496446b87e0b0e422c9a6e0bf5aecbc0d7cb738`

- `mu-plugins/sml-tsla-related-research.php`: `ff52337d9369283a9f56515b34fca01a0b68b82c6c18fd0d10998b4e65318d73`

## Excluded changes and dependencies

- The WordPress database-backed WPCode snippet 5827 was changed to skip an XHG title suffix; that database change is not included here. The snippet itself is not portable with the files alone.
- XHG and other page/content/metadata edits, WordPress settings, active plugin state, deployment and cache settings, IndexNow keys, and credentials are not included. Do not infer that an index or crawler has accepted any URL.
- The deployed Loop Letter API and editor files, landing pages, access controls outside the included safety plugin, and database data are not included and require independent reconciliation against production. The safety plugin alone does not implement or prove paid entitlements.
- The TSLA related-research plugin links post ID 11828 to page ID 19516 and depends on the current site content and URL; validate both before any separate deployment.
- The XHG plugin is specifically scoped to post ID 22513 and depends on the current site template. The research plugin depends on the existing market-data endpoints and configured source. Validate IDs, dependencies and behavior before any separate deployment.

## Local regression tests

From the repository root, run the `tools/test-*.php` files added in this branch individually with PHP. They use isolated WordPress stubs and do not replace a live WordPress integration test. The search tests cover scope, eligibility and status reporting; the research tests cover dated inputs, unavailable scenarios and visible/schema FAQ consistency.
