/* COLLABZA UI Interactions (Vanilla JS - Zero Build Step) */
(function () {
    'use strict';

    // Theme Switcher (Icon-based Light / Dark persistence)
    var rootEl = document.documentElement;
    var moonSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
    var sunSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>';
    var syncThemeButtons = function (theme) {
        var isDark = theme === 'dark';
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            btn.setAttribute('aria-label', isDark ? 'Switch to light theme' : 'Switch to dark theme');
            btn.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            btn.innerHTML = isDark ? sunSvg : moonSvg;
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
            var stateEl = document.getElementById('filterState');
            var cityEl = document.getElementById('filterCity');
            var typeEl = document.getElementById('filterType');

            var q = queryEl ? queryEl.value.trim().toLowerCase() : '';
            var cat = catEl ? catEl.value.trim().toLowerCase() : '';
            var state = stateEl ? stateEl.value.trim().toLowerCase() : '';
            var city = cityEl ? cityEl.value.trim().toLowerCase() : '';
            var type = typeEl ? typeEl.value.trim().toLowerCase() : '';

            var visibleCount = 0;

            cards.forEach(function (card) {
                var text = (card.getAttribute('data-text') || '').toLowerCase();
                var cardCat = (card.getAttribute('data-category') || '').toLowerCase();
                var cardState = (card.getAttribute('data-state') || '').toLowerCase();
                var cardCity = (card.getAttribute('data-city') || '').toLowerCase();
                var cardType = (card.getAttribute('data-type') || '').toLowerCase();

                var matchQ = !q || text.indexOf(q) !== -1;
                var matchCat = !cat || cardCat.split(/\s+/).indexOf(cat) !== -1;
                var matchState = !state || cardState.indexOf(state) !== -1;
                var matchCity = !city || cardCity.indexOf(city) !== -1;
                var matchType = !type || cardType.split(/\s+/).indexOf(type) !== -1;

                if (matchQ && matchCat && matchState && matchCity && matchType) {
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

    // Dependent Select Filtering (Country -> State -> City -> Locality, Category -> Subcategory)
    var bindDependentSelect = function (parentAttr, childAttr, dataAttr, requireParent) {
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
                var allow = opt.value === ''
                    || (requireParent ? (selectedParent !== '' && opt.parentVal === selectedParent) : (!selectedParent || opt.parentVal === selectedParent));
                if (allow) {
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
            childEl.dispatchEvent(new Event('change'));
        };

        parentEl.addEventListener('change', sync);
        sync();
    };

    bindDependentSelect('data-country-select', 'data-state-select', 'data-country-id', true);
    bindDependentSelect('data-state-select', 'data-city-select', 'data-state-id', true);
    bindDependentSelect('data-city-select', 'data-locality-select', 'data-city-id', false);
    bindDependentSelect('data-category-select', 'data-subcategory-select', 'data-category-id', false);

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


(function () {
    'use strict';

    function slugifyText(value) {
        return String(value || '')
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 140);
    }

    function initCategoryAdminAndDependentSelects() {
        document.querySelectorAll('[data-slug-target]').forEach(function (slugInput) {
            if (slugInput.value.trim() !== '') {
                slugInput.dataset.slugManual = '1';
            }
            slugInput.addEventListener('input', function () {
                slugInput.dataset.slugManual = slugInput.value.trim() === '' ? '0' : '1';
            });
        });

        document.querySelectorAll('[data-slug-source]').forEach(function (nameInput) {
            var targetKey = nameInput.getAttribute('data-slug-source');
            var slugInput = targetKey ? document.querySelector('[data-slug-target="' + targetKey + '"]') : null;
            if (!slugInput) return;

            nameInput.addEventListener('input', function () {
                if (slugInput.dataset.slugManual === '1') return;
                slugInput.value = slugifyText(nameInput.value);
            });
        });

        function openModal(modal) {
            if (!modal) return;
            modal.classList.add('is-open');
            var firstInput = modal.querySelector('input:not([type="hidden"]), select');
            if (firstInput) firstInput.focus();
        }

        function closeAllModals() {
            document.querySelectorAll('.cz-modal.is-open').forEach(function (modal) {
                modal.classList.remove('is-open');
            });
        }

        document.querySelectorAll('[data-edit-category]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var modal = document.getElementById('editCategoryModal');
                var form = document.getElementById('editCategoryForm');
                if (!modal || !form) return;
                try {
                    var data = JSON.parse(btn.getAttribute('data-edit-category') || '{}');
                    form.action = btn.getAttribute('data-update-url') || '';
                    document.getElementById('editCatName').value = data.name || '';
                    var slugEl = document.getElementById('editCatSlug');
                    slugEl.value = data.slug || '';
                    slugEl.dataset.slugManual = slugEl.value.trim() !== '' ? '1' : '0';
                    document.getElementById('editCatOrder').value = String(data.sort_order != null ? data.sort_order : 0);
                    document.getElementById('editCatActive').value = String(data.is_active != null ? data.is_active : 1);
                    document.getElementById('editCatDesc').value = data.description || '';
                    openModal(modal);
                } catch (e) {}
            });
        });

        document.querySelectorAll('[data-edit-subcategory]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var modal = document.getElementById('editSubcategoryModal');
                var form = document.getElementById('editSubcategoryForm');
                if (!modal || !form) return;
                try {
                    var data = JSON.parse(btn.getAttribute('data-edit-subcategory') || '{}');
                    form.action = btn.getAttribute('data-update-url') || '';
                    document.getElementById('editSubCatId').value = String(data.category_id || '');
                    document.getElementById('editSubName').value = data.name || '';
                    var slugEl = document.getElementById('editSubSlug');
                    slugEl.value = data.slug || '';
                    slugEl.dataset.slugManual = slugEl.value.trim() !== '' ? '1' : '0';
                    document.getElementById('editSubOrder').value = String(data.sort_order != null ? data.sort_order : 0);
                    document.getElementById('editSubActive').value = String(data.is_active != null ? data.is_active : 1);
                    openModal(modal);
                } catch (e) {}
            });
        });

        document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
            btn.addEventListener('click', closeAllModals);
        });

        document.querySelectorAll('.cz-modal').forEach(function (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeAllModals();
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeAllModals();
        });

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || !form.matches || !form.matches('form[data-confirm]')) return;
            var msg = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(msg)) {
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        }, true);

        document.querySelectorAll('[data-dependent-target]').forEach(function (parentSelect) {
            var targetId = parentSelect.getAttribute('data-dependent-target');
            var childSelect = targetId ? document.getElementById(targetId) : null;
            if (!childSelect) return;

            function syncChild() {
                var parentVal = parentSelect.value;
                var selectedOpt = childSelect.options[childSelect.selectedIndex];
                var mustReset = false;

                Array.prototype.forEach.call(childSelect.options, function (opt) {
                    var optParent = opt.getAttribute('data-parent');
                    if (!optParent) {
                        opt.hidden = false;
                        opt.disabled = false;
                        return;
                    }
                    var match = parentVal !== '' && optParent === parentVal;
                    opt.hidden = !match;
                    opt.disabled = !match;
                    if (!match && opt === selectedOpt) {
                        mustReset = true;
                    }
                });

                if (mustReset) {
                    childSelect.value = '';
                }
            }

            parentSelect.addEventListener('change', syncChild);
            syncChild();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCategoryAdminAndDependentSelects);
    } else {
        initCategoryAdminAndDependentSelects();
    }
})();


(function () {
    'use strict';

    function initPhase11Widgets() {
        // 1. Collapsible Admin Sidebar Groups & Mobile Sidebar Drawer
        var sbStorageKey = 'collabza_sb_groups';
        var savedState = {};
        try {
            savedState = JSON.parse(localStorage.getItem(sbStorageKey) || '{}') || {};
        } catch (e) {
            savedState = {};
        }

        document.querySelectorAll('[data-sb-group]').forEach(function (group) {
            var key = group.getAttribute('data-sb-group');
            var btn = group.querySelector('[data-sb-group-toggle]');
            if (!btn || !key) return;

            if (!group.classList.contains('is-active-group') && savedState[key] === true) {
                group.classList.add('is-open');
                btn.setAttribute('aria-expanded', 'true');
            }

            btn.addEventListener('click', function () {
                var willOpen = !group.classList.contains('is-open');
                group.classList.toggle('is-open', willOpen);
                btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                savedState[key] = willOpen;
                try {
                    localStorage.setItem(sbStorageKey, JSON.stringify(savedState));
                } catch (e) {}
            });
        });

        var sbMobileBtn = document.querySelector('[data-sb-mobile-toggle]');
        if (sbMobileBtn) {
            sbMobileBtn.addEventListener('click', function () {
                var sidebar = sbMobileBtn.closest('.dashboard-sidebar');
                if (!sidebar) return;
                var open = sidebar.classList.toggle('is-mobile-nav-open');
                sbMobileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                sbMobileBtn.textContent = open ? 'Close' : 'Menu';
            });
        }

        // 2. Multi-Category & Multi-Subcategory Searchable Accordion Selector
        document.querySelectorAll('[data-ms-widget]').forEach(function (widget) {
            var searchInput = widget.querySelector('[data-ms-search]');
            var expandAllBtn = widget.querySelector('[data-ms-expand-all]');
            var collapseAllBtn = widget.querySelector('[data-ms-collapse-all]');
            var chipsWrap = widget.querySelector('[data-ms-chips]');
            var summaryEl = widget.querySelector('[data-ms-summary]');
            var catItems = widget.querySelectorAll('[data-ms-cat-item]');

            function refreshState() {
                var selectedCats = [];
                var selectedSubs = [];

                catItems.forEach(function (item) {
                    var cid = item.getAttribute('data-ms-cat-item');
                    var catCheck = item.querySelector('[data-ms-cat-check]');
                    var subChecks = item.querySelectorAll('[data-ms-sub-check]');
                    var badge = item.querySelector('[data-ms-cat-badge]');
                    var subCheckedInCat = 0;

                    if (catCheck && catCheck.checked) {
                        selectedCats.push({ id: cid, label: catCheck.getAttribute('data-label') || '', checkEl: catCheck });
                    }
                    subChecks.forEach(function (sc) {
                        if (sc.checked) {
                            subCheckedInCat++;
                            selectedSubs.push({
                                id: sc.getAttribute('data-ms-sub-check'),
                                label: sc.getAttribute('data-label') || '',
                                parentLabel: sc.getAttribute('data-parent-label') || '',
                                checkEl: sc
                            });
                        }
                    });

                    if (badge) {
                        badge.textContent = subCheckedInCat + ' / ' + subChecks.length + ' services';
                        badge.className = 'pill ' + ((catCheck && catCheck.checked) || subCheckedInCat > 0 ? 'pill-indigo' : 'pill-slate');
                    }
                });

                if (summaryEl) {
                    summaryEl.textContent = selectedCats.length + ' Categories · ' + selectedSubs.length + ' Services selected';
                }

                if (chipsWrap) {
                    chipsWrap.innerHTML = '';
                    selectedCats.forEach(function (cat) {
                        var chip = document.createElement('span');
                        chip.className = 'ms-chip';
                        chip.textContent = cat.label + ' ';
                        var rm = document.createElement('button');
                        rm.type = 'button';
                        rm.className = 'ms-chip-rm';
                        rm.setAttribute('aria-label', 'Remove category ' + cat.label);
                        rm.textContent = '×';
                        rm.addEventListener('click', function () {
                            cat.checkEl.checked = false;
                            var item = cat.checkEl.closest('[data-ms-cat-item]');
                            if (item) {
                                item.querySelectorAll('[data-ms-sub-check]').forEach(function (sc) { sc.checked = false; });
                            }
                            refreshState();
                        });
                        chip.appendChild(rm);
                        chipsWrap.appendChild(chip);
                    });

                    selectedSubs.forEach(function (sub) {
                        var chip = document.createElement('span');
                        chip.className = 'ms-chip ms-chip-sub';
                        chip.textContent = sub.label + ' ';
                        var rm = document.createElement('button');
                        rm.type = 'button';
                        rm.className = 'ms-chip-rm';
                        rm.setAttribute('aria-label', 'Remove service ' + sub.label);
                        rm.textContent = '×';
                        rm.addEventListener('click', function () {
                            sub.checkEl.checked = false;
                            refreshState();
                        });
                        chip.appendChild(rm);
                        chipsWrap.appendChild(chip);
                    });
                }
            }

            widget.querySelectorAll('[data-ms-toggle]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var item = btn.closest('[data-ms-cat-item]');
                    if (!item) return;
                    var open = item.classList.toggle('is-open');
                    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                    btn.textContent = open ? 'Hide' : 'Select';
                });
            });

            widget.querySelectorAll('[data-ms-cat-check]').forEach(function (catCheck) {
                catCheck.addEventListener('change', function () {
                    var item = catCheck.closest('[data-ms-cat-item]');
                    if (!item) return;
                    if (catCheck.checked) {
                        item.classList.add('is-open');
                        var t = item.querySelector('[data-ms-toggle]');
                        if (t) { t.setAttribute('aria-expanded', 'true'); t.textContent = 'Hide'; }
                    } else {
                        item.querySelectorAll('[data-ms-sub-check]').forEach(function (sc) {
                            sc.checked = false;
                        });
                    }
                    refreshState();
                });
            });

            widget.querySelectorAll('[data-ms-sub-check]').forEach(function (subCheck) {
                subCheck.addEventListener('change', function () {
                    if (subCheck.checked) {
                        var item = subCheck.closest('[data-ms-cat-item]');
                        var catCheck = item ? item.querySelector('[data-ms-cat-check]') : null;
                        if (catCheck && !catCheck.checked) {
                            catCheck.checked = true;
                        }
                    }
                    refreshState();
                });
            });

            if (expandAllBtn) {
                expandAllBtn.addEventListener('click', function () {
                    catItems.forEach(function (item) {
                        item.classList.add('is-open');
                        var t = item.querySelector('[data-ms-toggle]');
                        if (t) { t.setAttribute('aria-expanded', 'true'); t.textContent = 'Hide'; }
                    });
                });
            }

            if (collapseAllBtn) {
                collapseAllBtn.addEventListener('click', function () {
                    catItems.forEach(function (item) {
                        item.classList.remove('is-open');
                        var t = item.querySelector('[data-ms-toggle]');
                        if (t) { t.setAttribute('aria-expanded', 'false'); t.textContent = 'Select'; }
                    });
                });
            }

            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    var q = searchInput.value.trim().toLowerCase();
                    catItems.forEach(function (item) {
                        var catName = item.getAttribute('data-ms-cat-name') || '';
                        var catMatches = !q || catName.indexOf(q) !== -1;
                        var anySubMatches = false;
                        item.querySelectorAll('[data-ms-sub-item]').forEach(function (subEl) {
                            var subName = subEl.getAttribute('data-ms-sub-name') || '';
                            var match = !q || catMatches || subName.indexOf(q) !== -1;
                            subEl.style.display = match ? '' : 'none';
                            if (match) anySubMatches = true;
                        });
                        var showCat = catMatches || anySubMatches;
                        item.style.display = showCat ? '' : 'none';
                        if (q && showCat) {
                            item.classList.add('is-open');
                        }
                    });
                });
            }

            refreshState();
        });

        // 3. Dynamic Category-Specific Portfolio Field Renderer
        var pfCatSelect = document.querySelector('[data-portfolio-cat-select]');
        var pfSchemaWrap = document.getElementById('pfDynamicSchemaWrap');
        var pfSchemaTitle = document.getElementById('pfDynamicSchemaTitle');
        var pfMediaHint = document.getElementById('pfDynamicMediaHint');
        var pfFieldsGrid = document.getElementById('pfDynamicFieldsGrid');

        if (pfCatSelect && pfSchemaWrap && pfFieldsGrid) {
            var schemas = {};
            var oldMeta = {};
            try { schemas = JSON.parse(pfSchemaWrap.getAttribute('data-portfolio-schemas') || '{}') || {}; } catch (e) {}
            try { oldMeta = JSON.parse(pfSchemaWrap.getAttribute('data-portfolio-old-meta') || '{}') || {}; } catch (e) {}

            var renderPortfolioFields = function () {
                var cid = String(pfCatSelect.value || '');
                var cfg = cid && schemas[cid] ? schemas[cid] : null;
                if (!cfg || !Array.isArray(cfg.fields) || cfg.fields.length === 0) {
                    pfSchemaWrap.style.display = 'none';
                    pfFieldsGrid.innerHTML = '';
                    return;
                }

                pfSchemaTitle.textContent = cfg.config_label || 'Category-Specific Portfolio Details';
                if (pfMediaHint && Array.isArray(cfg.allowed_media_types)) {
                    pfMediaHint.textContent = 'Suggested: ' + cfg.allowed_media_types.join(', ');
                }
                pfFieldsGrid.innerHTML = '';

                cfg.fields.forEach(function (field) {
                    var group = document.createElement('div');
                    group.className = field.type === 'textarea' ? 'form-group full' : 'form-group';
                    var label = document.createElement('label');
                    label.className = 'form-label';
                    label.textContent = field.label || field.key;
                    if (field.required) {
                        var reqSpan = document.createElement('span');
                        reqSpan.className = 'req';
                        reqSpan.textContent = ' *';
                        label.appendChild(reqSpan);
                    }
                    group.appendChild(label);

                    var prevVal = oldMeta && oldMeta[field.key] != null ? String(oldMeta[field.key]) : '';
                    var inputEl;
                    if (field.type === 'textarea') {
                        inputEl = document.createElement('textarea');
                        inputEl.rows = 2;
                        inputEl.value = prevVal;
                    } else if (field.type === 'select' && Array.isArray(field.options)) {
                        inputEl = document.createElement('select');
                        var defOpt = document.createElement('option');
                        defOpt.value = '';
                        defOpt.textContent = 'Select...';
                        inputEl.appendChild(defOpt);
                        field.options.forEach(function (optVal) {
                            var opt = document.createElement('option');
                            opt.value = optVal;
                            opt.textContent = optVal;
                            if (prevVal === optVal) opt.selected = true;
                            inputEl.appendChild(opt);
                        });
                    } else {
                        inputEl = document.createElement('input');
                        inputEl.type = field.type === 'url' ? 'url' : (field.type === 'number' ? 'number' : 'text');
                        inputEl.value = prevVal;
                    }

                    inputEl.className = 'form-control';
                    inputEl.name = 'meta[' + field.key + ']';
                    if (field.placeholder) inputEl.placeholder = field.placeholder;
                    if (field.required) inputEl.required = true;
                    group.appendChild(inputEl);
                    pfFieldsGrid.appendChild(group);
                });

                pfSchemaWrap.style.display = 'block';
            };

            pfCatSelect.addEventListener('change', renderPortfolioFields);
            renderPortfolioFields();
        }

        // 4. Admin Portfolio Config Builder (+ Add Field button)
        document.querySelectorAll('[data-add-cfg-field]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var cid = btn.getAttribute('data-add-cfg-field');
                var container = cid ? document.querySelector('[data-cfg-fields-container="' + cid + '"]') : null;
                if (!container) return;
                var row = document.createElement('div');
                row.className = 'cfg-field-row';
                row.style.cssText = 'display:grid;grid-template-columns:1.1fr 1.2fr 0.8fr 1.3fr auto;gap:8px;align-items:center;padding:8px;border:1px solid var(--border-light);border-radius:10px;background:var(--bg-page);';
                row.innerHTML =
                    '<input type="text" name="field_label[]" class="form-control" placeholder="Field Label" required>' +
                    '<input type="text" name="field_key[]" class="form-control" placeholder="field_key">' +
                    '<select name="field_type[]" class="form-control"><option value="text">Text</option><option value="textarea">Textarea</option><option value="url">Url</option><option value="number">Number</option><option value="select">Select</option></select>' +
                    '<input type="text" name="field_placeholder[]" class="form-control" placeholder="Placeholder or options (comma-sep)">' +
                    '<input type="hidden" name="field_options[]" value="">' +
                    '<button type="button" class="btn btn-danger btn-sm" onclick="this.closest(\'.cfg-field-row\').remove()">Remove</button>';
                container.appendChild(row);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPhase11Widgets);
    } else {
        initPhase11Widgets();
    }

    // Contact Us Segmented Form Switcher (Preserves unsent field inputs across both panels)
    var contactTabs = document.querySelectorAll('[data-contact-tab]');
    if (contactTabs.length > 0) {
        var switchContactTab = function (target) {
            contactTabs.forEach(function (btn) {
                var active = btn.getAttribute('data-contact-tab') === target;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            document.querySelectorAll('[data-contact-panel]').forEach(function (panel) {
                var match = panel.getAttribute('data-contact-panel') === target;
                panel.hidden = !match;
                panel.classList.toggle('is-active', match);
            });
        };
        contactTabs.forEach(function (btn) {
            btn.addEventListener('click', function () {
                switchContactTab(btn.getAttribute('data-contact-tab'));
            });
        });
        var initialTab = (window.location.hash === '#support-ticket' || window.location.search.indexOf('tab=support') !== -1) ? 'support' : null;
        var activeBtn = document.querySelector('[data-contact-tab].is-active');
        if (initialTab) {
            switchContactTab(initialTab);
        } else if (activeBtn) {
            switchContactTab(activeBtn.getAttribute('data-contact-tab'));
        }
    }

    // Native Web Share + Canonical Copy Fallback (Briefs & Public Profiles)
    document.querySelectorAll('[data-share-url]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var shareUrl = btn.getAttribute('data-share-url') || window.location.href;
            var shareTitle = btn.getAttribute('data-share-title') || document.title;
            var statusEl = btn.nextElementSibling && btn.nextElementSibling.hasAttribute('data-share-status') ? btn.nextElementSibling : null;

            var showCopied = function (msg) {
                if (statusEl) {
                    statusEl.textContent = msg;
                    statusEl.style.display = 'inline';
                    setTimeout(function () { statusEl.style.display = 'none'; }, 2800);
                } else {
                    var orig = btn.textContent;
                    btn.textContent = msg;
                    setTimeout(function () { btn.textContent = orig; }, 2200);
                }
            };

            if (navigator.share) {
                navigator.share({ title: shareTitle, url: shareUrl }).catch(function () {});
                return;
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(shareUrl).then(function () {
                    showCopied('Link copied');
                }).catch(function () {
                    showCopied(shareUrl);
                });
            } else {
                var tmp = document.createElement('input');
                tmp.value = shareUrl;
                document.body.appendChild(tmp);
                tmp.select();
                try { document.execCommand('copy'); showCopied('Link copied'); } catch (e) {}
                document.body.removeChild(tmp);
            }
        });
    });
})();
