<?php
/**
 * Shared Dependent Location Selector: Country (India default) -> State / UT -> City -> Optional Locality.
 *
 * Expected optional context:
 * - $locCountries, $locStates, $locCities, $locLocalities, $locDefaultCountryId
 * - $selectedCountryId, $selectedStateId, $selectedCityId, $selectedLocalityId
 * - $showLocalitySelect (bool, default true), $cityRequired (bool, default true), $errors (array), $locIdPrefix (string)
 */
$locPrefix = $locIdPrefix ?? 'loc';
$showLoc = $showLocalitySelect ?? true;
$isCityReq = $cityRequired ?? true;
$errs = $errors ?? [];

$countriesList = $locCountries ?? [];
$statesList = $locStates ?? [];
$citiesList = $locCities ?? ($cities ?? []);
$localitiesList = $locLocalities ?? ($localities ?? []);

// Infer selected state & country cleanly from selected city when editing legacy records
$selCity = (string) ($selectedCityId ?? old('city_id', ''));
$selLoc = (string) ($selectedLocalityId ?? old('locality_id', ''));
$selState = (string) ($selectedStateId ?? old('state_id', ''));
$selCountry = (string) ($selectedCountryId ?? old('country_id', ''));

if ($selState === '' && $selCity !== '') {
    foreach ($citiesList as $ciItem) {
        if ((string) $ciItem['id'] === $selCity && !empty($ciItem['state_id'])) {
            $selState = (string) $ciItem['state_id'];
            if ($selCountry === '' && !empty($ciItem['country_id'])) {
                $selCountry = (string) $ciItem['country_id'];
            }
            break;
        }
    }
}
if ($selCountry === '' && !empty($locDefaultCountryId)) {
    $selCountry = (string) $locDefaultCountryId;
}
?>
<?php if ($countriesList !== []): ?>
    <div class="form-group">
        <label class="form-label" for="<?= e($locPrefix) ?>Country">Country</label>
        <select id="<?= e($locPrefix) ?>Country" name="country_id" class="form-control" data-country-select>
            <?php foreach ($countriesList as $co): ?>
                <option value="<?= (int) $co['id'] ?>" <?= $selCountry === (string) $co['id'] ? 'selected' : '' ?>>
                    <?= e((string) $co['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
<?php endif; ?>

<?php if ($statesList !== []): ?>
    <div class="form-group">
        <label class="form-label" for="<?= e($locPrefix) ?>State">State / Union Territory <?= $isCityReq ? '<span class="req">*</span>' : '' ?></label>
        <select id="<?= e($locPrefix) ?>State" name="state_id" class="form-control" data-state-select>
            <option value="">Select state / UT...</option>
            <?php foreach ($statesList as $st): ?>
                <option value="<?= (int) $st['id'] ?>" data-country-id="<?= (int) ($st['country_id'] ?? $locDefaultCountryId ?? 0) ?>" <?= $selState === (string) $st['id'] ? 'selected' : '' ?>>
                    <?= e((string) $st['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
<?php endif; ?>

<div class="form-group">
    <label class="form-label" for="<?= e($locPrefix) ?>City">City <?= $isCityReq ? '<span class="req">*</span>' : '' ?></label>
    <select id="<?= e($locPrefix) ?>City" name="city_id" class="form-control <?= isset($errs['city_id']) ? 'is-invalid' : '' ?>" data-city-select <?= $isCityReq ? 'required' : '' ?>>
        <option value=""><?= $isCityReq ? 'Select city...' : 'Select city (optional)...' ?></option>
        <?php foreach ($citiesList as $city): ?>
            <option value="<?= (int) $city['id'] ?>" data-state-id="<?= (int) ($city['state_id'] ?? 0) ?>" <?= $selCity === (string) $city['id'] ? 'selected' : '' ?>>
                <?= e((string) $city['name']) ?><?= !empty($city['state_name']) ? ', ' . e((string) $city['state_name']) : '' ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?= field_error($errs, 'city_id') ?>
</div>

<?php if ($showLoc): ?>
    <div class="form-group">
        <label class="form-label" for="<?= e($locPrefix) ?>Locality">Locality / Area</label>
        <select id="<?= e($locPrefix) ?>Locality" name="locality_id" class="form-control <?= isset($errs['locality_id']) ? 'is-invalid' : '' ?>" data-locality-select>
            <option value="">Select locality (optional)...</option>
            <?php foreach ($localitiesList as $loc): ?>
                <option value="<?= (int) $loc['id'] ?>" data-city-id="<?= (int) $loc['city_id'] ?>" <?= $selLoc === (string) $loc['id'] ? 'selected' : '' ?>>
                    <?= e((string) $loc['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= field_error($errs, 'locality_id') ?>
    </div>
<?php endif; ?>
