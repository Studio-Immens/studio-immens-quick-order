# Timer Reparti Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add an optional, configurable elapsed-time timer to each station row in Ordini Reparti, without touching the station status controls.

**Architecture:** A new `SIQO_Station_Timer` class owns three options, the `_siqo_station_times` order meta, the server-rendered markup and the settings save hook. The existing card renderer prints one timer per station row. A small JS tick updates labels and threshold classes every 30 seconds. CSS only styles the pill and hides it in print.

**Tech Stack:** PHP 7.4+, WordPress options/meta, WooCommerce orders, vanilla JS (ES5-compatible), CSS.

**Spec:** `docs/superpowers/specs/2026-12-05-timer-reparti-design.md`

## Global Constraints

- Default is **off**: `siqo_station_timer_enabled = no`.
- Do not change the status pill, its buttons, or their behaviour.
- Do not touch Pro, fiscal files, `studio-immens-quick-order.php`, `readme.txt`, or any version constant.
- No timer in print output.
- All strings use text domain `studio-immens-quick-order`.
- Escape every attribute/text; use `absint`, `sanitize_key`, `wp_unslash`.
- Use Unix timestamps only for elapsed math.
- Keep PHP 7.4 compatible (no union types, no enums).
- The repo is shared with the fiscal session: commit only the files listed here.

## Review Focus

- A station in `ready`/`served` **without** a stored timestamp must show no timer, not a growing one.
- An order with two stations must show two independent timers.
- Reopening a station (`pending` after `ready`) must resume, not freeze.
- Timer disabled must produce no markup and no JS work.
- Elapsed ≥ 60 minutes must render `1h 05′`, not `65′`.
- Print preview must hide the timer.
- A browser clock off by hours must not falsify the timer (`data-server-now` offset).

---

### Task 1: Settings model, save hook and admin form

**Files:**
- Create: `includes/class-siqo-station-timer.php`
- Modify: `public/station-orders.php` (top: require the new file)
- Modify: `admin/pages/management-settings.php` (Catalogo section)
- Test: `tests/station-timer-contract.php`

**Interfaces:**
- Consumes: `SIQO_Management::can( 'manage_settings' )`.
- Produces:
  - `SIQO_Station_Timer::settings(): array{enabled:bool,warn:int,late:int}`
  - `SIQO_Station_Timer::normalize( $enabled, $warn, $late ): array{enabled:bool,warn:int,late:int}`
  - `SIQO_Station_Timer::handle_save(): void` (hooked on `admin_init`, priority 5)

- [ ] **Step 1: Write the failing settings test**

Create `tests/station-timer-contract.php`:

```php
<?php
$_SERVER['HTTP_HOST'] = 'localhost:10004';
require dirname( __DIR__, 4 ) . '/wp-load.php';

function siqo_assert( $condition, $message ) {
    if ( ! $condition ) {
        fwrite( STDERR, "FAIL: {$message}\n" );
        exit( 1 );
    }
    echo "ok - {$message}\n";
}

delete_option( 'siqo_station_timer_enabled' );
delete_option( 'siqo_station_timer_warn' );
delete_option( 'siqo_station_timer_late' );

$defaults = SIQO_Station_Timer::settings();
siqo_assert( false === $defaults['enabled'], 'timer is off by default' );
siqo_assert( 10 === $defaults['warn'], 'warn defaults to 10' );
siqo_assert( 20 === $defaults['late'], 'late defaults to 20' );

$clamped = SIQO_Station_Timer::normalize( 'yes', 0, 5 );
siqo_assert( true === $clamped['enabled'], 'yes enables the timer' );
siqo_assert( 1 === $clamped['warn'], 'warn clamps to 1' );
siqo_assert( 1 === $clamped['late'], 'late never goes below warn' );

$clamped = SIQO_Station_Timer::normalize( 'no', 30, 10 );
siqo_assert( false === $clamped['enabled'], 'no disables the timer' );
siqo_assert( 30 === $clamped['late'], 'late is raised to warn when lower' );

$clamped = SIQO_Station_Timer::normalize( 'yes', 999, 9999 );
siqo_assert( 240 === $clamped['warn'], 'warn clamps to 240' );
siqo_assert( 480 === $clamped['late'], 'late clamps to 480' );
```

- [ ] **Step 2: Run the test and verify it fails**

Run:

```powershell
$php = "C:\Users\mauro\AppData\Local\Programs\Local\resources\extraResources\lightning-services\php-8.2.29+0\bin\win64\php.exe"
& $php -c "C:\Users\mauro\.config\opencode\php-cli\php.ini" "C:\Users\mauro\Local Sites\sviluppo-locale\app\public\wp-content\plugins\studio-immens-quick-order\tests\station-timer-contract.php"
```

Expected: fatal error `Class "SIQO_Station_Timer" not found`.

- [ ] **Step 3: Implement the settings model**

Create `includes/class-siqo-station-timer.php`:

- Class `SIQO_Station_Timer` with constants:
  - `META_KEY = '_siqo_station_times'`
  - `OPT_ENABLED = 'siqo_station_timer_enabled'`
  - `OPT_WARN = 'siqo_station_timer_warn'`
  - `OPT_LATE = 'siqo_station_timer_late'`
- `init()` registers `admin_init` → `handle_save` at priority 5.
- `settings()` reads the three options and returns `normalize()`.
- `normalize( $enabled, $warn, $late )`:
  - enabled true only for `yes`, `1`, `true`.
  - warn = `max( 1, min( 240, absint( $warn ) ) )`.
  - late = `max( $warn, min( 480, absint( $late ) ) )`.
- `handle_save()`:
  - returns unless `_siqo_management_nonce` verifies `siqo_management_settings`;
  - returns unless `siqo_management_section === 'catalog'`;
  - returns unless `SIQO_Management::can( 'manage_settings' )`;
  - normalizes `isset( $_POST['siqo_station_timer_enabled'] ) ? 'yes' : 'no'`, warn and late;
  - updates the three options **without redirect** (the general handler redirects).
- End the file with `SIQO_Station_Timer::init();`.

Add at the top of `public/station-orders.php`, after the `ABSPATH` guard:

```php
require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-station-timer.php';
```

- [ ] **Step 4: Run the test and verify it passes**

Run the same command. Expected: five `ok -` lines, exit 0.

- [ ] **Step 5: Add the admin form**

In `admin/pages/management-settings.php`, inside `elseif ( 'catalog' === $section )`, after the "Reparti di preparazione" block:

```php
<?php
$siqo_timer = class_exists( 'SIQO_Station_Timer' )
    ? SIQO_Station_Timer::settings()
    : array( 'enabled' => false, 'warn' => 10, 'late' => 20 );
?>
<div class="siqo-admin-section">
    <h2><?php esc_html_e( 'Timer reparti', 'studio-immens-quick-order' ); ?></h2>
    <p><?php esc_html_e( 'Mostra da quanto tempo un ordine attende o è in preparazione. Puoi spegnerlo: non tutti i locali lo usano.', 'studio-immens-quick-order' ); ?></p>
    <form method="post">
        <?php wp_nonce_field( 'siqo_management_settings', '_siqo_management_nonce' ); ?>
        <input type="hidden" name="siqo_management_action" value="save">
        <input type="hidden" name="siqo_management_section" value="catalog">
        <label>
            <input type="checkbox" name="siqo_station_timer_enabled" value="yes" <?php checked( $siqo_timer['enabled'] ); ?>>
            <?php esc_html_e( 'Abilita il timer nei reparti', 'studio-immens-quick-order' ); ?>
        </label>
        <label>
            <?php esc_html_e( 'Attenzione dopo', 'studio-immens-quick-order' ); ?>
            <input type="number" name="siqo_station_timer_warn" min="1" max="240" value="<?php echo esc_attr( $siqo_timer['warn'] ); ?>">
            <?php esc_html_e( 'minuti', 'studio-immens-quick-order' ); ?>
        </label>
        <label>
            <?php esc_html_e( 'In ritardo dopo', 'studio-immens-quick-order' ); ?>
            <input type="number" name="siqo_station_timer_late" min="1" max="480" value="<?php echo esc_attr( $siqo_timer['late'] ); ?>">
            <?php esc_html_e( 'minuti', 'studio-immens-quick-order' ); ?>
        </label>
        <?php submit_button( __( 'Salva timer', 'studio-immens-quick-order' ) ); ?>
    </form>
</div>
```

- [ ] **Step 6: Lint and commit**

Run `php -l` on the new class, `station-orders.php` and `management-settings.php`.

```bash
git add includes/class-siqo-station-timer.php public/station-orders.php admin/pages/management-settings.php tests/station-timer-contract.php
git commit -m "feat(stations): timer reparti configurabile (impostazioni)"
```

---

### Task 2: Timer math, markup and state timestamps

**Files:**
- Modify: `includes/class-siqo-station-timer.php`
- Modify: `public/station-orders.php` (status handler)
- Test: `tests/station-timer-contract.php`

**Interfaces:**
- Consumes: `WC_Order`, `SIQO_Station_Timer::META_KEY`.
- Produces:
  - `SIQO_Station_Timer::record_time( WC_Order $order, string $station, string $status ): void`
  - `SIQO_Station_Timer::window( WC_Order $order, string $station, string $state ): ?array{start:int,end:int}`
  - `SIQO_Station_Timer::markup( int $start, int $end, int $warn, int $late ): string`

- [ ] **Step 1: Extend the test with markup and timestamps**

Append:

```php
$now = time();
$html = SIQO_Station_Timer::markup( $now - 12 * 60, 0, 10, 20 );
siqo_assert( false !== strpos( $html, 'data-station-timer' ), 'markup has the timer hook' );
siqo_assert( false !== strpos( $html, '12′' ), 'markup shows minutes' );
siqo_assert( false !== strpos( $html, 'is-warn' ), 'markup marks the warn band' );

$html = SIQO_Station_Timer::markup( $now - 25 * 60, 0, 10, 20 );
siqo_assert( false !== strpos( $html, 'is-late' ), 'markup marks the late band' );

$html = SIQO_Station_Timer::markup( $now - 65 * 60, 0, 10, 20 );
siqo_assert( false !== strpos( $html, '1h 05′' ), 'markup formats hours' );

$html = SIQO_Station_Timer::markup( $now - 12 * 60, $now - 2 * 60, 10, 20 );
siqo_assert( false !== strpos( $html, '10′' ), 'markup freezes on end' );
siqo_assert( false === strpos( $html, 'is-warn' ), 'frozen timer stays neutral' );

siqo_assert( '' === SIQO_Station_Timer::markup( 0, 0, 10, 20 ), 'no start, no timer' );

$order = wc_create_order();
$order->set_date_created( wp_date( 'Y-m-d H:i:s', $now - 12 * 60 ) );
$order->save();

SIQO_Station_Timer::record_time( $order, 'bar', 'ready' );
$order->save_meta_data();
$order = wc_get_order( $order->get_id() );
$times = $order->get_meta( SIQO_Station_Timer::META_KEY );
siqo_assert( isset( $times['bar']['ready'] ), 'ready timestamp is stored' );

$window = SIQO_Station_Timer::window( $order, 'bar', 'ready' );
siqo_assert( is_array( $window ) && $window['end'] > 0, 'ready window has an end' );

$window = SIQO_Station_Timer::window( $order, 'bar', 'pending' );
siqo_assert( is_array( $window ) && 0 === $window['end'], 'pending window has no end' );

$legacy = wc_create_order();
$legacy->save();
siqo_assert( null === SIQO_Station_Timer::window( $legacy, 'bar', 'ready' ), 'ready without timestamp has no timer' );
$legacy->delete( true );

$order->delete( true );
```

- [ ] **Step 2: Run and verify failure**

Run the test. Expected: fatal `Call to undefined method SIQO_Station_Timer::markup()`.

- [ ] **Step 3: Implement `record_time`, `window`, `markup`**

- `record_time()` reads `$order->get_meta( META_KEY )`, ensures the station array, writes `time()` under `$status`, and calls `$order->update_meta_data( META_KEY, $times )`; do **not** save inside the helper.
- `window()`:
  - start = `$order->get_date_created()` timestamp, or `0`;
  - end = `0` for `pending`/`preparing`;
  - end = `times[station]['ready']` for `ready`;
  - end = `times[station]['served'] ?? times[station]['ready']` for `served`;
  - return `null` when start is 0, or when the state is `ready`/`served` and end is 0;
  - return `array( 'start' => $start, 'end' => $end )`.
- `markup()`:
  - return `''` when `$start <= 0`;
  - elapsed = `max( 0, ( $end > 0 ? $end : time() ) - $start )`;
  - minutes = `(int) floor( $elapsed / 60 )`;
  - label = minutes < 60 ? `$minutes . '′'` : `floor( $minutes / 60 ) . 'h ' . str_pad( $minutes % 60, 2, '0', STR_PAD_LEFT ) . '′'`;
  - classes: `is-warn` when `minutes >= $warn && minutes < $late`; `is-late` when `minutes >= $late`;
  - output the span from the spec with `data-timer-start`, `data-timer-end`, `data-timer-warn`, `data-timer-late`, `aria-live="off"`, `aria-label`, `title` and the label.

In `siqo_station_ajax_update_status()`:
- In the `__all` served loop, call `SIQO_Station_Timer::record_time( $order, $order_station['slug'], 'served' )` for each station **before** `$order->save_meta_data()`.
- In the single-station branch, call `SIQO_Station_Timer::record_time( $order, $station, $status )` **before** `$order->save_meta_data()`.
- Do not change any response or redirect.

- [ ] **Step 4: Run the test and verify it passes**

Run the test. Expected: all `ok -` lines, exit 0.

- [ ] **Step 5: Lint and commit**

```bash
git add includes/class-siqo-station-timer.php public/station-orders.php tests/station-timer-contract.php
git commit -m "feat(stations): tempo per reparto e markup del timer"
```

---

### Task 3: Render the timer in each station row

**Files:**
- Modify: `public/station-orders.php` (`siqo_station_render_order_card`)

**Interfaces:**
- Consumes: `SIQO_Station_Timer::settings()`, `window()`, `markup()`.
- Produces: rendered `<span data-station-timer>` inside `.siqo-order-station`.

- [ ] **Step 1: Read settings once per card**

At the top of `siqo_station_render_order_card()`:

```php
$siqo_timer_settings = SIQO_Station_Timer::settings();
$siqo_timer_times    = $order->get_meta( SIQO_Station_Timer::META_KEY );
if ( ! is_array( $siqo_timer_times ) ) {
    $siqo_timer_times = array();
}
```

- [ ] **Step 2: Print the timer inside the station row**

In the `.siqo-order-station` loop, after the status pill and before `.siqo-order-station-actions`:

```php
<?php
if ( $siqo_timer_settings['enabled'] ) {
    $siqo_window = SIQO_Station_Timer::window( $order, $station_slug, $station_state );
    if ( $siqo_window ) {
        echo SIQO_Station_Timer::markup(
            (int) $siqo_window['start'],
            (int) $siqo_window['end'],
            (int) $siqo_timer_settings['warn'],
            (int) $siqo_timer_settings['late']
        );
    }
}
?>
```

- [ ] **Step 3: Add the server clock offset to the root**

On the `#siqo-station-orders` element add:

```php
data-server-now="<?php echo esc_attr( time() ); ?>"
```

- [ ] **Step 4: Verify the server render**

Run the contract test (still passes) and a manual render with an order in a station. Expected: timer present when the option is `yes`, absent when `no`, and no timer for a `ready` row without a timestamp.

- [ ] **Step 5: Lint and commit**

```bash
git add public/station-orders.php
git commit -m "feat(stations): timer visibile nelle righe reparto"
```

---

### Task 4: Live timer updates

**Files:**
- Modify: `public/js/siqo-station-orders.js`

**Interfaces:**
- Consumes: `[data-station-timer]`, `data-server-now`.
- Produces: label/class updates every 30 seconds and after each AJAX refresh.

- [ ] **Step 1: Add the offset and formatter**

Near the top-level variables:

```js
var serverNow = parseInt(root.getAttribute('data-server-now'), 10) || Math.floor(Date.now() / 1000);
var clockOffset = serverNow - Math.floor(Date.now() / 1000);
```

Add:

```js
function formatTimer(minutes) {
    if (minutes < 60) {
        return minutes + '′';
    }
    var hours = Math.floor(minutes / 60);
    var rest = minutes % 60;
    return hours + 'h ' + (rest < 10 ? '0' + rest : rest) + '′';
}

function updateStationTimers() {
    var nodes = root.querySelectorAll('[data-station-timer]');
    var now = Math.floor(Date.now() / 1000) + clockOffset;

    Array.prototype.forEach.call(nodes, function (node) {
        var start = parseInt(node.getAttribute('data-timer-start'), 10) || 0;
        if (!start) {
            return;
        }
        var end = parseInt(node.getAttribute('data-timer-end'), 10) || 0;
        var warn = parseInt(node.getAttribute('data-timer-warn'), 10) || 10;
        var late = parseInt(node.getAttribute('data-timer-late'), 10) || 20;
        var elapsed = Math.max(0, (end > 0 ? end : now) - start);
        var minutes = Math.floor(elapsed / 60);
        var label = formatTimer(minutes);

        node.textContent = label;
        node.classList.toggle('is-warn', minutes >= warn && minutes < late);
        node.classList.toggle('is-late', minutes >= late);
        node.setAttribute('aria-label', minutes + ' minuti trascorsi');
        node.setAttribute('title', minutes + ' minuti trascorsi');
    });
}
```

- [ ] **Step 2: Call it on load and after each refresh**

After `list.innerHTML = json.data.html;` add `updateStationTimers();`.

At the end, before `startPolling();`, add:

```js
updateStationTimers();
setInterval(function () {
    if (document.visibilityState === 'visible') {
        updateStationTimers();
    }
}, 30000);
```

In the existing `visibilitychange` handler, call `updateStationTimers();` before loading.

- [ ] **Step 3: Verify syntax**

Run `node --check public/js/siqo-station-orders.js`. Expected: no output, exit 0.

- [ ] **Step 4: Manual browser check**

On the local site, open Ordini Reparti with the timer enabled and a test order:
- label counts up;
- threshold classes change;
- refresh keeps the timer;
- ready/served freezes;
- reopening resumes.

- [ ] **Step 5: Commit**

```bash
git add public/js/siqo-station-orders.js
git commit -m "feat(stations): aggiornamento live del timer reparti"
```

---

### Task 5: Timer styles and print

**Files:**
- Modify: `public/css/siqo-station-orders.css`

- [ ] **Step 1: Add the pill styles**

After `.siqo-order-station-pill--served`:

```css
#siqo-station-orders .siqo-order-station-timer {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 34px;
    min-height: 24px;
    padding: 3px 8px;
    border-radius: 999px;
    background: #f1ece5;
    color: #6f6258;
    font-size: 10px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
    letter-spacing: 0.02em;
}

#siqo-station-orders .siqo-order-station-timer.is-warn {
    background: #fdf3d9;
    color: #8a5a00;
}

#siqo-station-orders .siqo-order-station-timer.is-late {
    background: #fde8e4;
    color: #a6462f;
}
```

- [ ] **Step 2: Hide it in print**

Add `.siqo-order-station-timer` to the `@media print` hide list.

- [ ] **Step 3: Verify visually**

Check desktop, tablet and phone widths: the pill stays aligned with the status pill and does not push the actions off-screen. Print preview must not show it.

- [ ] **Step 4: Commit**

```bash
git add public/css/siqo-station-orders.css
git commit -m "style(stations): pill del timer reparti"
```

---

### Task 6: Full verification and deploy

- [ ] **Step 1: Run the contract test**

```powershell
$php = "C:\Users\mauro\AppData\Local\Programs\Local\resources\extraResources\lightning-services\php-8.2.29+0\bin\win64\php.exe"
& $php -c "C:\Users\mauro\.config\opencode\php-cli\php.ini" "C:\Users\mauro\Local Sites\sviluppo-locale\app\public\wp-content\plugins\studio-immens-quick-order\tests\station-timer-contract.php"
```

Expected: all `ok -`, exit 0.

- [ ] **Step 2: Lint and JS check**

`php -l` on the class, `station-orders.php`, `management-settings.php`; `node --check` on the JS. All clean.

- [ ] **Step 3: Deploy only the timer files**

Copy to production:
- `includes/class-siqo-station-timer.php` (new)
- `public/station-orders.php`
- `admin/pages/management-settings.php`
- `public/js/siqo-station-orders.js`
- `public/css/siqo-station-orders.css`

Touch JS/CSS inside the container and clear the site caches. Do not copy the main plugin file, `readme.txt`, or any fiscal file. Do not bump the version.

- [ ] **Step 4: Production smoke test**

- Default state: timer off, no timer in the cards.
- Enable it from Impostazioni → Catalogo with warn 1 / late 2; save; reload Reparti.
- Verify a card with a pending station shows the timer and changes colour.
- Verify `ready` freezes and `served` stays frozen.
- Verify print preview hides it.
- Leave the setting off unless the user asks to enable it.

- [ ] **Step 5: Report**

Report the commits, the test output, the production URL to check, and the exact settings path.
