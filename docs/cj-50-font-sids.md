# CJ SID tracking for the 50 reviewed font pages

The 50 pages are listed in `cj-50-font-sids.csv`. The page and font IDs in each SID are WordPress post IDs. `p4f4c` means content on Sorren, and `p4f4q` means a quick CTA for the same post. These values identify the originating page and linked font, not a particular visitor or necessarily the item ultimately purchased.

The 27 December 2026 public-content review found exact MyFonts or Creative Market product URLs for 36 of the 50 posts. The other 14 currently have no matching product URL with a confirmed CJ advertiser. Their existing links remain unchanged. Some of the 36 products were reported unavailable or changed by the marketplace, and some links describe related editions. SIDs do not validate availability, price or edition. Review those destinations separately before using the reports to evaluate content.

The links use the CJ-generated deep-link IDs for Kreativ Font property 100743026 and Monotype (15735335) or Creative Market (15736042). Matching is restricted to each post's exact observed HTTPS host and path. Original query strings and fragments are preserved. The content filter only runs for the main queried single post, after shortcodes. Unrelated product, designer, foundry, license, already wrapped, and other-merchant URLs are not intentionally changed. The original three-page Creative Market pilot remains in place. The normal CJ converter continues for links outside this reviewed map.

To stop this extension, remove its 36 entries from `kreativ_cj_50_product_destinations()` and deploy. Page caches may need purging. Historical clicks and commissions have no new SID retroactively.

For sales, check Situation ID in transaction reports when the advertiser supplies it. Do not equate the linked font with the actual product purchased. On 27 December, CJ Insights reported that its Clicks metric cannot be combined with Situation IDs. Therefore the existence of an SID in a link does not establish that the current CJ report can show click counts per SID. Check the detailed reports separately and do not claim per-page click reporting until observed.

Run `php scripts/test-cj-sid-pilot.php` and `WP_CORE_DIR=/path/to/wordpress php scripts/test-cj-sid-html.php`. An isolated browser test with CJ's live auto-converter should also confirm the explicit deep link is not rewritten a second time. Test the final landing URL and inspect a CJ transaction or advertiser-assisted test to confirm SID appears in actual sales reporting. No purchase is required for a click test.
