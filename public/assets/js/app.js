/* COLLABZA UI Interactions (Vanilla JS - Zero Build Step) */
(function () {
    'use strict';

    // Theme Switcher (Light / Dark persistence)
    var rootEl = document.documentElement;
    var syncThemeButtons = function (theme) {
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
            btn.textContent = theme === 'dark' ? 'Light' : 'Dark';
        });
    };
    var activeTheme = rootEl.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    syncThemeButtons(activeTheme);
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var nextTheme = rootEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            rootEl.setAttribute('data-theme', nextTheme);
            try {
                localStorage.setItem('collabza_theme', nextTheme);
            } catch (e) {
                // ignore storage restriction
            }
            syncThemeButtons(nextTheme);
        });
    });

    // Mobile Navigation Drawer
    var toggleBtn = document.getElementById('navToggleBtn');
    var mobileDrawer = document.getElementById('mobileDrawer');

    if (toggleBtn && mobileDrawer) {
        toggleBtn.addEventListener('click', function () {
            var isOpen = mobileDrawer.classList.toggle('is-open');
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // Dual-track Workflow Switcher (Brands vs Creators)
    var tabButtons = document.querySelectorAll('[data-tab-target]');
    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var group = btn.getAttribute('data-tab-group');
            var targetId = btn.getAttribute('data-tab-target');

            document.querySelectorAll('[data-tab-group="' + group + '"]').forEach(function (b) {
                b.classList.remove('is-active');
                b.setAttribute('aria-selected', 'false');
            });
            btn.classList.add('is-active');
            btn.setAttribute('aria-selected', 'true');

            document.querySelectorAll('[data-tab-panel="' + group + '"]').forEach(function (panel) {
                if (panel.id === targetId) {
                    panel.classList.add('is-active');
                } else {
                    panel.classList.remove('is-active');
                }
            });
        });
    });

    // Live Client-Side Filter Preview on Public Directory / Requirements (progressive enhancement)
    var liveFilterInputs = document.querySelectorAll('[data-live-filter]');
    if (liveFilterInputs.length > 0) {
        var cards = document.querySelectorAll('[data-filter-card]');
        var emptyNotice = document.getElementById('filterEmptyNotice');

        var applyFilters = function () {
            var queryEl = document.getElementById('filterQuery');
            var catEl = document.getElementById('filterCategory');
            var cityEl = document.getElementById('filterCity');
            var typeEl = document.getElementById('filterType');

            var q = queryEl ? queryEl.value.trim().toLowerCase() : '';
            var cat = catEl ? catEl.value.trim().toLowerCase() : '';
            var city = cityEl ? cityEl.value.trim().toLowerCase() : '';
            var type = typeEl ? typeEl.value.trim().toLowerCase() : '';

            var visibleCount = 0;

            cards.forEach(function (card) {
                var text = (card.getAttribute('data-text') || '').toLowerCase();
                var cardCat = (card.getAttribute('data-category') || '').toLowerCase();
                var cardCity = (card.getAttribute('data-city') || '').toLowerCase();
                var cardType = (card.getAttribute('data-type') || '').toLowerCase();

                var matchQ = !q || text.indexOf(q) !== -1;
                var matchCat = !cat || cardCat === cat;
                var matchCity = !city || cardCity.indexOf(city) !== -1;
                var matchType = !type || cardType === type;

                if (matchQ && matchCat && matchCity && matchType) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (emptyNotice) {
                emptyNotice.style.display = visibleCount === 0 ? 'block' : 'none';
            }
        };

        liveFilterInputs.forEach(function (el) {
            el.addEventListener('input', applyFilters);
            el.addEventListener('change', applyFilters);
        });

        // Apply URL query pre-filled filters immediately on initial page load
        applyFilters();
    }

    // Password Visibility Toggle
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-toggle-password');
            var input = document.getElementById(targetId);
            if (!input) {
                return;
            }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        });
    });

    // Dependent Select Filtering (City -> Locality, Category -> Subcategory)
    var bindDependentSelect = function (parentAttr, childAttr, dataAttr) {
        var parentEl = document.querySelector('[' + parentAttr + ']');
        var childEl = document.querySelector('[' + childAttr + ']');
        if (!parentEl || !childEl) {
            return;
        }

        var options = Array.from(childEl.querySelectorAll('option')).map(function (opt) {
            return {
                value: opt.value,
                text: opt.textContent,
                parentVal: opt.getAttribute(dataAttr) || ''
            };
        });

        var sync = function () {
            var selectedParent = parentEl.value;
            var currentChildVal = childEl.value;
            childEl.innerHTML = '';

            options.forEach(function (opt) {
                if (opt.value === '' || !selectedParent || opt.parentVal === selectedParent) {
                    var el = document.createElement('option');
                    el.value = opt.value;
                    el.textContent = opt.text;
                    if (opt.parentVal) {
                        el.setAttribute(dataAttr, opt.parentVal);
                    }
                    if (opt.value === currentChildVal) {
                        el.selected = true;
                    }
                    childEl.appendChild(el);
                }
            });
        };

        parentEl.addEventListener('change', sync);
        sync();
    };

    bindDependentSelect('data-city-select', 'data-locality-select', 'data-city-id');
    bindDependentSelect('data-category-select', 'data-subcategory-select', 'data-category-id');

    // Form Submit Loading State
    document.querySelectorAll('form[data-submit-loading]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                var loadingText = btn.getAttribute('data-loading-text') || 'Please wait...';
                btn.setAttribute('data-original-text', btn.textContent);
                btn.textContent = loadingText;
                btn.disabled = true;
            }
        });
    });

    // Live Local File Image Preview
    document.querySelectorAll('input[type="file"][data-preview-target]').forEach(function (input) {
        input.addEventListener('change', function () {
            var targetId = input.getAttribute('data-preview-target');
            var img = document.getElementById(targetId);
            if (!img || !input.files || !input.files[0]) {
                return;
            }
            var reader = new FileReader();
            reader.onload = function (ev) {
                if (ev.target && typeof ev.target.result === 'string') {
                    img.src = ev.target.result;
                    img.style.display = 'block';
                }
            };
            reader.readAsDataURL(input.files[0]);
        });
    });

    // Portfolio Lightbox / Video Modal Preview
    var modal = document.getElementById('portfolioLightboxModal');
    if (modal) {
        var modalTitle = document.getElementById('lightboxTitle');
        var modalBody = document.getElementById('lightboxBody');
        var closeModal = function () {
            modal.classList.remove('is-open');
            if (modalBody) {
                modalBody.innerHTML = '';
            }
        };

        document.querySelectorAll('[data-lightbox-open]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var title = btn.getAttribute('data-title') || 'Portfolio Preview';
                var type = btn.getAttribute('data-type') || 'image';
                var src = btn.getAttribute('data-src') || '';
                var desc = btn.getAttribute('data-desc') || '';
                var extUrl = btn.getAttribute('data-ext-url') || '';

                if (modalTitle) {
                    modalTitle.textContent = title;
                }
                if (modalBody) {
                    modalBody.innerHTML = '';
                    if (type === 'video' && src) {
                        var iframe = document.createElement('iframe');
                        iframe.className = 'video-embed-frame';
                        iframe.src = src;
                        iframe.setAttribute('allowfullscreen', 'true');
                        iframe.setAttribute('loading', 'lazy');
                        modalBody.appendChild(iframe);
                    } else if (src) {
                        var img = document.createElement('img');
                        img.src = src;
                        img.alt = title;
                        img.style.width = '100%';
                        img.style.borderRadius = '12px';
                        img.style.maxHeight = '62vh';
                        img.style.objectFit = 'contain';
                        modalBody.appendChild(img);
                    }
                    if (desc) {
                        var p = document.createElement('p');
                        p.style.margin = '14px 0 0';
                        p.style.color = 'var(--text-secondary)';
                        p.textContent = desc;
                        modalBody.appendChild(p);
                    }
                    if (extUrl) {
                        var link = document.createElement('a');
                        link.href = extUrl;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                        link.className = 'btn btn-primary btn-sm';
                        link.style.marginTop = '14px';
                        link.textContent = 'Open Project Link';
                        modalBody.appendChild(link);
                    }
                }
                modal.classList.add('is-open');
            });
        });

        modal.querySelectorAll('[data-lightbox-close]').forEach(function (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        });
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                closeModal();
            }
        });
    }
})();
