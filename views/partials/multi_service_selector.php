<?php
/**
 * Reusable Multi-Category & Multi-Subcategory Searchable Accordion Selector.
 *
 * Expected optional variables:
 *   $msTree (array<int, array<string, mixed>>)
 *   $msSelectedCatIds (array<int, int>)
 *   $msSelectedSubIds (array<int, int>)
 *   $msTitle (string)
 *   $msSubtitle (string)
 *   $msError (string)
 *   $msWidgetId (string)
 */
$msTree = $msTree ?? [];
$msSelectedCatIds = array_map('intval', $msSelectedCatIds ?? []);
$msSelectedSubIds = array_map('intval', $msSelectedSubIds ?? []);
$msWidgetId = $msWidgetId ?? 'msSelector';
$msTitle = $msTitle ?? 'Categories & Services';
$msSubtitle = $msSubtitle ?? 'Select one or more main categories, then choose specific subcategories under each. Selecting a category does not auto-select all services.';
$msError = $msError ?? '';
?>
<div class="ms-box" id="<?= e($msWidgetId) ?>" data-ms-widget>
    <div class="ms-head">
        <div>
            <label class="form-label" style="margin:0;"><?= e($msTitle) ?> <span class="req">*</span></label>
            <p class="muted" style="margin:3px 0 0;font-size:0.8rem;"><?= e($msSubtitle) ?></p>
        </div>
        <span class="pill pill-indigo" data-ms-summary>
            <?= count($msSelectedCatIds) ?> Categories &middot; <?= count($msSelectedSubIds) ?> Services selected
        </span>
    </div>

    <?php if ($msError !== ''): ?>
        <div class="field-error" style="margin-top:6px;"><?= e($msError) ?></div>
    <?php endif; ?>

    <div class="ms-toolbar">
        <input type="search" class="form-control ms-search-input" placeholder="Search categories or services (e.g. Logo, Reels, Shopify, Meta Ads)..." data-ms-search autocomplete="off">
        <button type="button" class="btn btn-outline btn-sm" data-ms-expand-all>Expand All</button>
        <button type="button" class="btn btn-outline btn-sm" data-ms-collapse-all>Collapse All</button>
    </div>

    <div class="ms-chips-wrap" data-ms-chips aria-live="polite"></div>

    <div class="ms-accordions" data-ms-list>
        <?php foreach ($msTree as $cat): ?>
            <?php
            $cid = (int) ($cat['id'] ?? 0);
            $cName = (string) ($cat['name'] ?? '');
            $cDesc = (string) ($cat['description'] ?? '');
            $subs = is_array($cat['subcategories'] ?? null) ? $cat['subcategories'] : [];
            $isCatChecked = in_array($cid, $msSelectedCatIds, true);
            $catSubSelectedCount = 0;
            foreach ($subs as $s) {
                if (in_array((int) ($s['id'] ?? 0), $msSelectedSubIds, true)) {
                    $catSubSelectedCount++;
                }
            }
            $isOpen = $isCatChecked || $catSubSelectedCount > 0;
            ?>
            <div class="ms-acc-item <?= $isOpen ? 'is-open' : '' ?>" data-ms-cat-item="<?= $cid ?>" data-ms-cat-name="<?= e(strtolower($cName)) ?>">
                <div class="ms-acc-header">
                    <label class="ms-cat-label">
                        <input type="checkbox"
                               name="service_category_ids[]"
                               value="<?= $cid ?>"
                               data-ms-cat-check="<?= $cid ?>"
                               data-label="<?= e($cName) ?>"
                               <?= $isCatChecked ? 'checked' : '' ?>>
                        <span>
                            <strong class="ms-cat-title"><?= e($cName) ?></strong>
                            <?php if ($cDesc !== ''): ?>
                                <span class="ms-cat-desc"><?= e($cDesc) ?></span>
                            <?php endif; ?>
                        </span>
                    </label>
                    <div class="ms-acc-meta">
                        <span class="pill <?= ($isCatChecked || $catSubSelectedCount > 0) ? 'pill-indigo' : 'pill-slate' ?>" data-ms-cat-badge="<?= $cid ?>">
                            <?= $catSubSelectedCount ?> / <?= count($subs) ?> services
                        </span>
                        <button type="button" class="btn btn-ghost btn-sm ms-acc-toggle" data-ms-toggle="<?= $cid ?>" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>" aria-label="Toggle <?= e($cName) ?> subcategories">
                            <?= $isOpen ? 'Hide' : 'Select' ?>
                        </button>
                    </div>
                </div>
                <div class="ms-acc-body" data-ms-cat-body="<?= $cid ?>">
                    <?php if ($subs === []): ?>
                        <div class="muted" style="font-size:0.8rem;">No subcategories listed under this category yet.</div>
                    <?php else: ?>
                        <div class="ms-sub-grid">
                            <?php foreach ($subs as $sub): ?>
                                <?php
                                $sid = (int) ($sub['id'] ?? 0);
                                $sName = (string) ($sub['name'] ?? '');
                                $sChecked = in_array($sid, $msSelectedSubIds, true);
                                ?>
                                <label class="ms-sub-chip" data-ms-sub-item="<?= $sid ?>" data-ms-sub-name="<?= e(strtolower($sName)) ?>">
                                    <input type="checkbox"
                                           name="service_subcategory_ids[]"
                                           value="<?= $sid ?>"
                                           data-ms-sub-check="<?= $sid ?>"
                                           data-parent-cat="<?= $cid ?>"
                                           data-label="<?= e($sName) ?>"
                                           data-parent-label="<?= e($cName) ?>"
                                           <?= $sChecked ? 'checked' : '' ?>>
                                    <span><?= e($sName) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
