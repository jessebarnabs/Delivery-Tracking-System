<?php
require_once __DIR__ . '/includes/init.php';

$code = strtoupper(query('code'));
$delivery = null;
$events = [];
$error = '';

if ($code !== '') {
    $stmt = db()->prepare(
        'SELECT d.*, u.full_name AS rider_name
         FROM deliveries d LEFT JOIN users u ON u.id = d.rider_id
         WHERE d.tracking_code = ?'
    );
    $stmt->execute([$code]);
    $delivery = $stmt->fetch();

    if (!$delivery) {
        $error = 'We could not find a parcel with that code. Please check it and try again.';
    } else {
        $stmt = db()->prepare(
            'SELECT status, note, created_at FROM delivery_events
             WHERE delivery_id = ? ORDER BY created_at'
        );
        $stmt->execute([$delivery['id']]);
        $events = $stmt->fetchAll();
    }
}

// Show only aggregate information on the public page; no customer details or tracking codes.
$publicCounts = array_fill_keys(array_keys(statuses()), 0);
foreach (db()->query('SELECT status, COUNT(*) AS total FROM deliveries GROUP BY status')->fetchAll() as $row) {
    $publicCounts[$row['status']] = (int) $row['total'];
}
$allDeliveries = array_sum($publicCounts);
$inProgress = $allDeliveries - $publicCounts['delivered'];

$stepTimes = [];
foreach ($events as $event) {
    if (!isset($stepTimes[$event['status']])) {
        $stepTimes[$event['status']] = $event['created_at'];
    }
}
$stepIndex = $delivery ? step_index($delivery['status']) : -1;
$pageTitle = 'Track your parcel';
$active = 'track';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="wrap hero-inner">
        <div class="hero-copy">
            <span class="eyebrow">TrackIt</span>
            <h1>Where is my parcel?</h1>
            <p class="lead">Enter the tracking code from your receipt to see the delivery status.</p>
            <form class="track-form" method="get" action="index.php">
                <input class="track-input" type="text" name="code" value="<?= e($code) ?>" placeholder="TRK-XXXXXX" maxlength="10" pattern="TRK-[A-Z0-9]{6}" title="Use the format TRK-XXXXXX." data-track-code required>
                <button class="btn btn-accent" type="submit">Track parcel</button>
            </form>
            <p class="hero-hint">Demo tracking code: <code>TRK-4KD9PM</code></p>
        </div>
    </div>
</section>

<section class="wrap section" aria-label="Live delivery summary">
    <div class="page-head">
        <div><h2>Delivery overview</h2><p class="sub">Live totals from the TrackIt database.</p></div>
    </div>
    <div class="grid grid-3">
        <div class="stat"><div><div class="stat-value"><?= $allDeliveries ?></div><div class="stat-label">Total deliveries</div></div></div>
        <div class="stat"><div><div class="stat-value"><?= $inProgress ?></div><div class="stat-label">In progress</div></div></div>
        <div class="stat"><div><div class="stat-value"><?= $publicCounts['delivered'] ?></div><div class="stat-label">Delivered</div></div></div>
    </div>
</section>

<?php if ($error): ?>
    <div class="wrap"><div class="alert alert-warning"><?= e($error) ?></div></div>
<?php endif; ?>

<?php if ($delivery): ?>
    <div class="wrap">
        <article class="result">
            <div class="result-head">
                <div><div class="small muted">Tracking code</div><div class="result-code"><?= e($delivery['tracking_code']) ?></div></div>
                <div class="right">
                    <span class="status-pill <?= e(status_class($delivery['status'])) ?>"><?= e(status_label($delivery['status'])) ?></span>
                    <div class="small muted" style="margin-top:6px">Booked <?= e(fmt_date($delivery['created_at'])) ?></div>
                </div>
            </div>

            <ol class="stepper">
                <?php $i = 0; foreach (tracking_steps() as $status => $label):
                    $done = $stepIndex > $i;
                    $current = $stepIndex === $i;
                    $time = $status === 'pending'
                        ? ($stepTimes['pending'] ?? $stepTimes['assigned'] ?? null)
                        : ($stepTimes[$status] ?? null);
                ?>
                    <li class="step<?= $done ? ' is-done' : '' ?><?= $current ? ' is-current' : '' ?>">
                        <span class="step-dot"><?= $done ? '✓' : $i + 1 ?></span>
                        <span class="step-label"><?= e($label) ?></span>
                        <?php if ($time): ?><span class="step-time"><?= e(date('d M, H:i', strtotime($time))) ?></span><?php endif; ?>
                    </li>
                <?php $i++; endforeach; ?>
            </ol>

            <div class="result-body">
                <div class="detail-panel">
                    <h3>Delivery details</h3>
                    <ul class="meta-list">
                        <li><span>Recipient</span><strong><?= e(mask_name($delivery['recipient_name'])) ?></strong></li>
                        <li><span>Phone</span><strong><?= e(mask_phone($delivery['recipient_phone'])) ?></strong></li>
                        <li><span>Parcel</span><strong><?= e($delivery['parcel_description']) ?></strong></li>
                        <li><span>From</span><strong><?= e(mask_address($delivery['pickup_address'])) ?></strong></li>
                        <li><span>To</span><strong><?= e(mask_address($delivery['dropoff_address'])) ?></strong></li>
                    </ul>
                </div>
                <div class="timeline-panel">
                    <h3>Delivery timeline</h3>
                    <ul class="timeline">
                        <?php foreach (array_reverse($events) as $index => $event): ?>
                            <li class="tl-item<?= $index === 0 ? ' is-latest' : '' ?>">
                                <span class="tl-dot"></span>
                                <div class="tl-body">
                                    <div class="tl-top"><strong><?= e(status_label($event['status'])) ?></strong><span class="tl-time"><?= e(fmt_datetime($event['created_at'])) ?></span></div>
                                    <p><?= e($event['note']) ?></p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="result-foot">To check for a new update, refresh this page.</div>
        </article>
    </div>
<?php elseif ($code === ''): ?>
    <section class="wrap section">
        <div class="grid grid-3">
            <div class="card"><div class="card-body"><h3>1. Book</h3><p class="small muted">The dispatcher enters delivery details and gives the customer a tracking code.</p></div></div>
            <div class="card"><div class="card-body"><h3>2. Update</h3><p class="small muted">The rider updates the parcel status as it moves to the customer.</p></div></div>
            <div class="card"><div class="card-body"><h3>3. Confirm</h3><p class="small muted">The rider enters the customer's PIN to finish the delivery.</p></div></div>
        </div>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
