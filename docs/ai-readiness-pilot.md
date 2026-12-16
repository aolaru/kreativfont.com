# AI readiness: measurement and ten-page pilot

## Content cohort

On 15 December 2026 the following published WordPress posts were updated. The first six were selected from earlier Search Console review, the next three already participate in the CJ SID pilot, and Belta is an indexing-recovery sample. They are not a randomized experiment.

| Page | Post ID | Main update |
| --- | ---: | --- |
| Bootzy TM | 232416 | Compare its distressed display treatment with Collidge. |
| The Silver Editorial | 221692 | Original summary, usage advice, and distinction between the original and expanded editions. |
| Strange Muse | 223783 | Practical script selection and Brenda comparison; remove redundant conflicting credit labels. |
| Collidge | 222428 | Practical ligature advice and Bootzy comparison. |
| TAN Waverly | 220153 | OpenType usage and comparison with The Silver. |
| TAN Tangkiwood | 221700 | Usage guidance and comparison with TAN Waverly. |
| Greenstone Script and Summer Hearts | 94746 | Remove embedded ad markup and link to a formal script. |
| Brenda Script | 92606 | Remove embedded ad markup and compare another script. |
| Stalingrad | 92469 | Remove embedded ad markup and compare another script. |
| Belta | 2655 | Refresh the thin description using the MyFonts family listing; remove stale pricing and add usage and licensing guidance. |

The legacy Belta purchase link redirects to its current MyFonts product page. A separate `/fonts/belta-new` listing appears in related posts; assess its relationship to this page before considering a merge or redirect.

## Events

The theme's existing analytics script sends these events when the existing Google tag is available. The added events do not include typed text, image contents, result text or full destination URLs. The ordinary GA page context remains subject to the site's existing configuration.

| Event | Meaning | Parameters |
| --- | --- | --- |
| `font_cta_click` | Existing shortcode/quick CTA, plus recognized older marketplace buttons inside font content. | Existing fields; legacy buttons add `cta_placement=legacy_content`. |
| `font_tool_start` | Pairing request submitted, or identifier passed its client-side submission checks. | `tool_name`; pairing also sends the fixed `tool_mode`. |
| `font_tool_result` | Pairing results rendered, or identifier reported a successful response. | Same fixed tool parameters. |
| `font_tool_error` | The respective tool reported an error after starting. | Same fixed tool parameters. |
| `pro_checkout_click` | The Pro landing-page purchase button was clicked. | `content_type=pro`. |

Tool result events do not establish that the recommendation was accurate. A Pro button click is not a completed checkout or purchase; verify the checkout provider's purchase integration separately. Events can be absent due to blockers, tag availability or measurement settings. They are not a replacement for CJ commissions.

The GA4 property has event-scoped custom dimensions for `tool_name` (Font tool), `tool_mode` (Font tool mode) and `cta_placement` (Font CTA placement), created 15 December 2026. They apply prospectively and can take time to appear in reports. `cta_placement` is currently provided for recognized legacy buttons; older events and other CTA styles need not have this value.

The tested analytics file was deployed individually through the WordPress theme editor on 15 December 2026. On 16 December, GA4's event detail showed seven `font_cta_click` events with `cta_placement=legacy_content` for 15–16 December, confirming that this new button measurement reached GA4. In the same report, the new tool and Pro button event names had not appeared; low use or processing delay are possible, and those paths still need production verification.

The deployment-protection change includes the analytics code in the theme source, backs up the live theme before deploying, preserves server-only files by omitting mirror deletion, and verifies the published analytics file. Removed repository files are no longer automatically removed from production; retire them separately after review. The live backup covers the theme directory, not the separate root `robots.txt` that the workflow also updates.

The analytics code intentionally excludes webdriver and headless clients; browser fixture verification removes that guard only in a local copy. Check production using an ordinary browser and GA4 Realtime/DebugView without making a purchase. Avoid uploading an identifier image solely for testing unless the tool's public-sharing terms are understood.

## Affiliate attribution

The existing SID rollout is limited to Greenstone, Brenda and Stalingrad. The CJ Performance by Link report showed one click on Creative Market link `15736042` on 15 December 2026, but the report does not break down clicks by SID, so the specific Greenstone test SID remains unverified. A recorded commission with an SID, or an advertiser-assisted test, is needed to verify sale attribution. The remaining Creative Market and MyFonts buttons depend on the existing CJ auto-converter; this work does not prove that each link earns commission.

For evaluation, compare each pilot URL's Search Console clicks and impressions against a matched earlier period, use GA4 events for observed on-site actions, and use CJ for recorded commissions. Note that changes on 15 December and variations in traffic quality make direct before/after attribution uncertain.
