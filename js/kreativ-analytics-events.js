(function () {
    'use strict';

    if (navigator.webdriver || /headless|phantomjs/i.test(navigator.userAgent || '')) {
        return;
    }

    var config = window.kreativAnalyticsConfig || {};

    function track(eventName, parameters) {
        if (typeof window.gtag !== 'function') {
            return;
        }

        window.gtag('event', eventName, parameters || {});
    }

    function destinationType(link) {
        if (!link || !link.href) {
            return 'unknown';
        }

        try {
            var destination = new URL(link.href, window.location.origin);

            return destination.hostname === window.location.hostname ? 'internal' : destination.hostname;
        } catch (error) {
            return 'unknown';
        }
    }

    function destinationHost(link) {
        if (!link || !link.href) {
            return 'unknown';
        }

        try {
            return new URL(link.href, window.location.origin).hostname || 'unknown';
        } catch (error) {
            return 'unknown';
        }
    }

    function referrerHost() {
        if (!document.referrer) {
            return 'direct';
        }

        try {
            return new URL(document.referrer).hostname || 'unknown';
        } catch (error) {
            return 'unknown';
        }
    }

    document.addEventListener('submit', function (event) {
        if (event.target.matches('.kreativ-search-form')) {
            track('font_search', { content_type: config.contentType || 'site' });
        }
    });

    // Observe the existing tools rather than collecting the text or image a visitor submits.
    function observeTools() {
        document.querySelectorAll('.kfm-tab-panel').forEach(function (panel) {
            var form = panel.querySelector('.kfm-form');
            var results = panel.querySelector('.kfm-results');
            var status = panel.querySelector('.kfm-status');
            var mode = panel.dataset.kfmPanel;
            if (!form || !results || !status || ['pairing', 'similar', 'compare'].indexOf(mode) === -1) return;
            var pending = false;
            var sawLoading = false;
            form.addEventListener('submit', function () {
                if (pending || results.classList.contains('kfm-results--loading')) return;
                pending = true;
                sawLoading = false;
                track('font_tool_start', { tool_name: 'pairing', tool_mode: mode });
            }, true);
            var observer = new MutationObserver(function () {
                if (!pending) return;
                if (results.classList.contains('kfm-results--loading')) {
                    sawLoading = true;
                    return;
                }
                if (!sawLoading) return;
                if (status.classList.contains('kfm-status-error')) {
                    pending = false;
                    track('font_tool_error', { tool_name: 'pairing', tool_mode: mode });
                } else if (results.textContent.trim()) {
                    pending = false;
                    track('font_tool_result', { tool_name: 'pairing', tool_mode: mode });
                }
            });
            observer.observe(results, { attributes: true, attributeFilter: ['class'], childList: true, subtree: true, characterData: true });
            observer.observe(status, { attributes: true, attributeFilter: ['class'], childList: true, subtree: true, characterData: true });
        });

        var identifier = document.querySelector('#gpt-font-id-form');
        var result = document.querySelector('#gpt-font-id-result');
        if (!identifier || !result) return;
        var pendingIdentifier = false;
        document.addEventListener('submit', function (event) {
            // The plugin sets aria-busy synchronously only after its validation passes.
            if (event.target !== identifier || identifier.getAttribute('aria-busy') !== 'true' || pendingIdentifier) return;
            pendingIdentifier = true;
            track('font_tool_start', { tool_name: 'identifier' });
        });
        new MutationObserver(function () {
            if (!pendingIdentifier || result.hidden) return;
            if (result.classList.contains('success')) {
                pendingIdentifier = false;
                track('font_tool_result', { tool_name: 'identifier' });
            } else if (result.classList.contains('error')) {
                pendingIdentifier = false;
                track('font_tool_error', { tool_name: 'identifier' });
            }
        }).observe(result, { attributes: true, attributeFilter: ['class', 'hidden'], childList: true });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', observeTools);
    else observeTools();

    document.addEventListener('click', function (event) {
        var target = event.target.closest('a, button');

        if (!target) {
            return;
        }

        if (target.matches('.kreativ-font-cta-button')) {
            track('font_cta_click', {
                content_type: config.contentType || 'font',
                destination_type: destinationType(target),
                destination_host: destinationHost(target),
                cta_label: (target.textContent || '').trim().slice(0, 100),
                transport_type: 'beacon'
            });
            return;
        }

        // Older font posts use a plain Bootstrap button instead of the shortcode.
        if (config.contentType === 'font' && target.matches('.kreativ-post-content a.btn') &&
            ['creativemarket.com', 'www.creativemarket.com', 'myfonts.com', 'www.myfonts.com', 'jdoqocy.com', 'www.jdoqocy.com'].indexOf(destinationHost(target)) !== -1) {
            track('font_cta_click', {
                content_type: 'font', destination_type: destinationType(target),
                destination_host: destinationHost(target), cta_placement: 'legacy_content', transport_type: 'beacon'
            });
            return;
        }

        if (target.matches('a.kpro-landing-button')) {
            track('pro_checkout_click', { content_type: 'pro', transport_type: 'beacon' });
            return;
        }

        if (target.matches('.kreativ-font-cta-secondary')) {
            track('font_secondary_cta_click', {
                content_type: config.contentType || 'font',
                destination_type: destinationType(target),
                destination_host: destinationHost(target),
                cta_label: (target.textContent || '').trim().slice(0, 100),
                transport_type: 'beacon'
            });
            return;
        }

        if (target.matches('.kreativ-font-filter')) {
            track('font_filter_click', { content_type: config.contentType || 'archive' });
            return;
        }

        if (target.matches('[data-kreativ-save-font]')) {
            track('font_save', { content_type: config.contentType || 'font' });
            return;
        }

        if (target.matches('[data-kreativ-research-compare]')) {
            track('font_compare', { content_type: config.contentType || 'font' });
            return;
        }

        if (target.matches('.kreativ-share-copy')) {
            track('font_share_copy', { content_type: config.contentType || 'font' });
        }
    });

    if (config.isNotFound) {
        track('not_found_view', {
            content_type: 'not_found',
            not_found_path: window.location.pathname,
            referrer_host: referrerHost(),
            transport_type: 'beacon'
        });
    }
})();
