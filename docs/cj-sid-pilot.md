# CJ SID pilot

The pilot covers the primary commercial purchase CTAs on Greenstone (post 94746), Brenda Script (92606), and Stalingrad (92469). Only HTTPS Creative Market destinations are wrapped. Other links, merchants, free downloads, and pages continue through the existing CJ auto-converter.

CJ's account deep-link builder generated the Creative Market link ID 15736042 for property 100743026. The wrapper preserves the original destination as the encoded `url` parameter. SIDs use `p{page ID}f{font post ID}{placement}`: `q` is the prominent quick CTA, `c` the in-content shortcode CTA. In this pilot the page and font IDs are the same. These are content identifiers, not visitor identifiers.

Before production, check CJ's current Creative Market partnership and deep-link permissions and verify links in a staging environment with the actual CJ script. After deployment, compare baseline clicks and commissions and verify each SID in CJ reporting. A reported test click confirms click tracking; only an attributed sale or an advertiser-assisted test can confirm that SID reaches commission detail. Do not make a purchase solely to test tracking.

The pilot only attributes the originating CTA. The purchased item may be different, and product details depend on the advertiser. Existing sales cannot be retroactively attributed. To stop the pilot, remove the IDs from `kreativ_cj_pilot_url` in `inc/cj-sid-pilot.php` and deploy normally. Cached pages may need purging after rollout or rollback.

Run `php scripts/test-cj-sid-pilot.php` and `php scripts/test-cj-enqueue.php` for local checks.
