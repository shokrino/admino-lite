(function () {
    'use strict';

    function init() {
        var button = document.getElementById('admino-scroll-top');
        if (!button) return;

        var page = document.scrollingElement || document.documentElement;
        var targets = [page];
        var scheduled = false;
        var visible = false;
        var hideTimer;

        function update() {
            scheduled = false;
            targets = targets.filter(function (target) { return target.isConnected; });
            var nextVisible = targets.some(function (target) { return target.scrollTop > 240; });
            if (visible === nextVisible) return;
            visible = nextVisible;
            window.clearTimeout(hideTimer);
            button.disabled = !visible;
            if (visible) {
                button.hidden = false;
                window.requestAnimationFrame(function () {
                    window.requestAnimationFrame(function () {
                        if (visible) button.classList.add('is-visible');
                    });
                });
            } else {
                button.classList.remove('is-visible');
                var delay = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 180;
                hideTimer = window.setTimeout(function () { if (!visible) button.hidden = true; }, delay);
            }
        }

        function scheduleUpdate(event) {
            var target = event && event.target;
            var content = document.getElementById('wpbody-content');
            // Full-height editor/content panes can scroll independently of the page.
            if (target && target.nodeType === 1 && content && content.contains(target) &&
                !target.closest('nav, [role="dialog"], textarea, select') &&
                target.clientHeight >= window.innerHeight / 2 && target.clientWidth >= content.clientWidth * .6 &&
                targets.indexOf(target) === -1) {
                targets.push(target);
            }
            if (!scheduled) {
                scheduled = true;
                window.requestAnimationFrame(update);
            }
        }

        button.addEventListener('click', function (event) {
            var behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth';
            targets.forEach(function (target) {
                if (target.isConnected && target.scrollTop > 0) target.scrollTo({top:0, behavior:behavior});
            });
            if (event.detail === 0) {
                var content = document.getElementById('wpbody-content');
                if (content) {
                    if (!content.hasAttribute('tabindex')) {
                        content.setAttribute('tabindex', '-1');
                        content.addEventListener('blur', function () { content.removeAttribute('tabindex'); }, {once:true});
                    }
                    content.focus({preventScroll:true});
                }
            }
        });

        document.addEventListener('scroll', scheduleUpdate, {capture:true, passive:true});
        window.addEventListener('resize', scheduleUpdate, {passive:true});
        window.addEventListener('pageshow', scheduleUpdate);
        update();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
