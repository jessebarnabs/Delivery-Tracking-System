<?php
require_once __DIR__ . '/includes/init.php';
require_role('rider');

$riderId = (int) current_user()['id'];

// The rider can update only a job assigned to their account.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $deliveryId = (int) post('delivery_id');

    $stmt = db()->prepare('SELECT * FROM deliveries WHERE id = ? AND rider_id = ?');
    $stmt->execute([$deliveryId, $riderId]);
    $delivery = $stmt->fetch();

    if (!$delivery) {
        flash_set('error', 'This delivery is not assigned to you.');
        redirect('rider.php');
    }

    $next = next_rider_status($delivery['status']);
    if (!$next) {
        flash_set('error', 'This delivery cannot be updated.');
    } elseif ($next === 'delivered') {
        $pin = post('pin');
        if (!preg_match('/^\d{4}$/', $pin) || !password_verify($pin, $delivery['pin_hash'])) {
            flash_set('error', 'Enter the correct four-digit customer PIN.');
        } else {
            update_delivery_status($deliveryId, 'delivered', default_note('delivered'), $riderId);
            flash_set('success', 'Delivery marked as delivered.');
        }
    } else {
        update_delivery_status($deliveryId, $next, default_note($next), $riderId);
        flash_set('success', 'Delivery updated to ' . status_label($next) . '.');
    }
    redirect('rider.php');
}

$stmt = db()->prepare(
    "SELECT * FROM deliveries
     WHERE rider_id = ? AND status IN ('assigned', 'picked_up', 'in_transit', 'out_for_delivery')
     ORDER BY created_at"
);
$stmt->execute([$riderId]);
$jobs = $stmt->fetchAll();

$pageTitle = 'My deliveries';
$active = 'rider';
require __DIR__ . '/includes/header.php';
?>
<div class="wrap">
    <div class="page-head">
        <div>
            <h1>My deliveries</h1>
            <p class="sub">Update each parcel as you deliver it.</p>
        </div>
        <span class="status-pill st-assigned"><?= count($jobs) ?> active</span>
    </div>

    <section class="section">
        <?php if (!$jobs): ?>
            <div class="card"><div class="empty"><strong>No active deliveries</strong>The dispatcher will assign work here.</div></div>
        <?php else: ?>
            <div class="stack">
                <?php foreach ($jobs as $job): $next = next_rider_status($job['status']); ?>
                    <article class="job">
                        <div class="job-head">
                            <div>
                                <div class="job-code"><?= e($job['tracking_code']) ?></div>
                                <div class="small muted"><?= e($job['parcel_description']) ?></div>
                            </div>
                            <span class="status-pill <?= e(status_class($job['status'])) ?>"><?= e(status_label($job['status'])) ?></span>
                        </div>
                        <div class="job-route">
                            <div class="route-point"><span class="route-dot"></span><div><small>Pick up from</small><strong><?= e($job['pickup_address']) ?></strong></div></div>
                            <div class="route-point"><span class="route-dot end"></span><div><small>Deliver to</small><strong><?= e($job['dropoff_address']) ?></strong></div></div>
                        </div>
                        <div class="job-foot">
                            <form method="post" action="rider.php" class="pin-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="delivery_id" value="<?= (int) $job['id'] ?>">
                                <?php if ($next === 'delivered'): ?>
                                    <input class="input" type="text" name="pin" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" data-delivery-pin placeholder="PIN" aria-label="Customer PIN" required>
                                <?php endif; ?>
                                <button class="btn btn-primary" type="submit"><?= e(rider_action_label($job['status'])) ?></button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
