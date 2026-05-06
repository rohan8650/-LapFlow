<?php
/**
 * renderLocationFields()
 * Renders Country, State, City <select> dropdowns.
 * Requires: common/location_data.php (loaded automatically)
 *
 * @param string $selCity     Pre-selected city
 * @param string $selState    Pre-selected state
 * @param string $selCountry  Pre-selected country  (default 'India')
 * @param string $cityName    form field name for city    (default 'city')
 * @param string $stateName   form field name for state   (default 'state')
 * @param string $countryName form field name for country (default 'country')
 * @param string $colClass    Bootstrap col class         (default 'col-md-4')
 */
function renderLocationFields(
  string $selCity     = '',
  string $selState    = '',
  string $selCountry  = 'India',
  string $cityName    = 'city',
  string $stateName   = 'state',
  string $countryName = 'country',
  string $colClass    = 'col-md-4'
): void {
  // Load data into local scope
  require __DIR__ . '/location_data.php';
  // $indian_states, $cities_by_state, $countries are now available

  // Build city list for pre-selected state
  $cityList = $cities_by_state[$selState] ?? [];
  if ($selCity && !in_array($selCity, $cityList)) {
    $cityList[] = $selCity;
    sort($cityList);
  }

  // Encode cities map for JS (once per page via a flag)
  static $jsInjected = false;
  $citiesJson = json_encode($cities_by_state, JSON_UNESCAPED_UNICODE);
?>
  <!-- Country -->
  <div class="<?= htmlspecialchars($colClass) ?>">
    <label class="lf-form-label">Country</label>
    <select name="<?= htmlspecialchars($countryName) ?>"
            class="lf-form-control"
            id="loc_<?= htmlspecialchars($countryName) ?>"
            onchange="lfLocCountryChange('<?= htmlspecialchars($stateName, ENT_QUOTES) ?>','<?= htmlspecialchars($cityName, ENT_QUOTES) ?>')">
      <option value="">-- Select Country --</option>
      <?php foreach ($countries as $c): ?>
        <option value="<?= htmlspecialchars($c) ?>"<?= $selCountry === $c ? ' selected' : '' ?>>
          <?= htmlspecialchars($c) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <!-- State -->
  <div class="<?= htmlspecialchars($colClass) ?>">
    <label class="lf-form-label">State</label>
    <select name="<?= htmlspecialchars($stateName) ?>"
            class="lf-form-control"
            id="loc_<?= htmlspecialchars($stateName) ?>"
            onchange="lfLocStateChange('<?= htmlspecialchars($cityName, ENT_QUOTES) ?>')">
      <option value="">-- Select State --</option>
      <?php foreach ($indian_states as $s): ?>
        <option value="<?= htmlspecialchars($s) ?>"<?= $selState === $s ? ' selected' : '' ?>>
          <?= htmlspecialchars($s) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <!-- City -->
  <div class="<?= htmlspecialchars($colClass) ?>">
    <label class="lf-form-label">City</label>
    <select name="<?= htmlspecialchars($cityName) ?>"
            class="lf-form-control"
            id="loc_<?= htmlspecialchars($cityName) ?>">
      <option value="">-- Select City --</option>
      <?php foreach ($cityList as $city): ?>
        <option value="<?= htmlspecialchars($city) ?>"<?= $selCity === $city ? ' selected' : '' ?>>
          <?= htmlspecialchars($city) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

<?php if (!$jsInjected): $jsInjected = true; ?>
<script>
(function() {
  var _cities = <?= $citiesJson ?>;
  var _states = <?= json_encode($indian_states, JSON_UNESCAPED_UNICODE) ?>;

  window.lfLocStateChange = function(cityName) {
    var stateEl = document.getElementById('loc_' + cityName.replace('city','state'));
    var cityEl  = document.getElementById('loc_' + cityName);
    if (!stateEl || !cityEl) return;
    var state  = stateEl.value;
    var cities = _cities[state] || [];
    cityEl.innerHTML = '<option value="">-- Select City --</option>';
    cities.forEach(function(c) {
      var o = document.createElement('option');
      o.value = c; o.textContent = c;
      cityEl.appendChild(o);
    });
  };

  window.lfLocCountryChange = function(stateName, cityName) {
    var countryEl = document.getElementById('loc_' + stateName.replace('state','country'));
    var stateEl   = document.getElementById('loc_' + stateName);
    var cityEl    = document.getElementById('loc_' + cityName);
    if (!countryEl || !stateEl || !cityEl) return;

    var isIndia = countryEl.value === 'India';
    stateEl.disabled = !isIndia;
    cityEl.disabled  = !isIndia;

    if (isIndia) {
      // Restore state options
      stateEl.innerHTML = '<option value="">-- Select State --</option>';
      _states.forEach(function(s) {
        var o = document.createElement('option');
        o.value = s; o.textContent = s;
        stateEl.appendChild(o);
      });
      cityEl.innerHTML = '<option value="">-- Select City --</option>';
    } else {
      stateEl.innerHTML = '<option value="">N/A</option>';
      cityEl.innerHTML  = '<option value="">N/A</option>';
    }
  };
})();
</script>
<?php endif; ?>
<?php
} // end function
