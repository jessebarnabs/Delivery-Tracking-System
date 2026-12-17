<?php
require_once __DIR__ . '/includes/init.php';
require_role('dispatcher');

$pdo = db();
$fields = [
    'sender_name' => 'Sender name',
    'sender_phone' => 'Sender phone',
    'pickup_address' => 'Pickup address',
    'recipient_name' => 'Recipient name',
    'recipient_phone' => 'Recipient phone',
    'dropoff_address' => 'Drop-off address',
    'parcel_description' => 'Parcel description',
];
$form = [];
foreach ($fields as $name => $label) {
    $form[$name] = post($name);
}
$errors = [];
$selectedId = (int) query('id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');

    if ($action === 'create') {
        foreach ($fields as $name => $label) {
            if ($form[$name] === '') {
                $errors[] = $label . ' is required.';
            }
        }
        foreach (['sender_phone', 'recipient_phone'] as $name) {
            $digits = preg_replace('/\D+/', '', $form[$name]);
            if ($form[$name] !== '' && (strlen($digits) < 9 || strlen($digits) > 15)) {
                $errors[] = 'Phone numbers must contain 9 to 15 digits.';
                break;
            }
        }

        if (!$errors) {
            $code = generate_tracking_code();
            $pin = generate_pin();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO deliveries
                        (tracking_code, sender_name, sender_phone, recipient_name, recipient_phone,
                         pickup_address, dropoff_address, parcel_description, status, pin_hash, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $code,
                    $form['sender_name'],
                    $form['sender_phone'],
                    $form['recipient_name'],
                    $form['recipient_phone'],
                    $form['pickup_address'],
                    $form['dropoff_address'],
                    $form['parcel_description'],
                    'pending',
                    password_hash($pin, PASSWORD_DEFAULT),
                    current_user()['id'],
                ]);
                $deliveryId = (int) $pdo->lastInsertId();

                $event = $pdo->prepare(
                    'INSERT INTO delivery_events (delivery_id, status, note, created_by)
                     VALUES (?, ?, ?, ?)'
                );
                $event->execute([$deliveryId, 'pending', default_note('pending'), current_user()['id']]);
                $pdo->commit();
            } catch (Throwable $error) {
                $pdo->rollBack();
                throw $error;
            }

            // Show the un-hashed PIN once, after the delivery has been saved.
            $_SESSION['pin_reveal'] = ['id' => $deliveryId, 'pin' => $pin];
            flash_set('success', 'Delivery created. Give its tracking code and PIN to the customer.');
            redirect('dashboard.php?id=' . $deliveryId);
        }
    } elseif ($action === 'assign') {
        $selectedId = (int) post('delivery_id');
        $riderId = (int) post('rider_id');
        $stmt = $pdo->prepare('SELECT id, status FROM deliveries WHERE id = ?');
        $stmt->execute([$selectedId]);
        $selected = $stmt->fetch();

        if (!$selected) {
            $errors[] = 'Delivery not found.';
        } elseif ($selected['status'] === 'delivered') {
            $errors[] = 'This delivery is already complete.';
        } else {
            $stmt = $pdo->prepare(
                "SELECT id FROM users WHERE id = ? AND role = 'rider' AND is_active = 1"
            );
            $stmt->execute([$riderId]);
            if (!$stmt->fetch()) {
                $errors[] = 'Choose an active rider.';
            } else {
                $pdo->beginTransaction();
                try {
                    $pdo->prepare('UPDATE deliveries SET rider_id = ? WHERE id = ?')
                        ->execute([$riderId, $selectedId]);

                    if ($selected['status'] === 'pending') {
                        $pdo->prepare("UPDATE deliveries SET status = 'assigned' WHERE id = ?")
                            ->execute([$selectedId]);
                        $event = $pdo->prepare(
                            'INSERT INTO delivery_events (delivery_id, status, note, created_by)
                             VALUES (?, ?, ?, ?)'
                        );
                        $event->execute([
                            $selectedId,
                            'assigned',
                            default_note('assigned'),
                            current_user()['id'],
                        ]);
                    }
                    $pdo->commit();
                } catch (Throwable $error) {
                    $pdo->rollBack();
                    throw $error;
                }

                flash_set('success', 'Rider assigned.');
                redirect('dashboard.php?id=' . $selectedId . '#delivery-details');
            }
        }
    }
}

// Summary counts are read from the TrackIt database.
$counts = array_fill_keys(array_keys(statuses()), 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM deliveries GROUP BY status')->fetchAll() as $row) {
    $counts[$row['status']] = (int) $row['total'];
}
$total = array_sum($counts);
$activeCount = $total - $counts['delivered'];

// Search and filters are optional, so the first view shows all deliveries.
$search = query('search');
$statusFilter = query('status');
$riderFilter = query('rider');
$where = [];
$values = [];
if ($search !== '') {
    $where[] = '(d.tracking_code LIKE ? OR d.recipient_name LIKE ?)';
    $values[] = '%' . $search . '%';
    $values[] = '%' . $search . '%';
}
if (isset(statuses()[$statusFilter])) {
    $where[] = 'd.status = ?';
    $values[] = $statusFilter;
}
if ($riderFilter !== '' && ctype_digit($riderFilter)) {
    $where[] = 'd.rider_id = ?';
    $values[] = (int) $riderFilter;
}
$sql = 'SELECT d.id, d.tracking_code, d.recipient_name, d.dropoff_address,
               d.parcel_description, d.status, d.created_at, u.full_name AS rider_name
        FROM deliveries d LEFT JOIN users u ON u.id = d.rider_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY d.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($values);
$deliveries = $stmt->fetchAll();
$riders = rider_list();

$delivery = null;
$events = [];
if ($selectedId > 0) {
    $stmt = $pdo->prepare(
        'SELECT d.*, u.full_name AS rider_name
         FROM deliveries d LEFT JOIN users u ON u.id = d.rider_id
         WHERE d.id = ?'
    );
    $stmt->execute([$selectedId]);
    $delivery = $stmt->fetch();
    if (!$delivery) {
        http_response_code(404);
        exit('Delivery not found.');
    }
    $stmt = $pdo->prepare(
        'SELECT status, note, created_at FROM delivery_events
         WHERE delivery_id = ? ORDER BY created_at DESC, id DESC'
    );
    $stmt->execute([$selectedId]);
    $events = $stmt->fetchAll();
}

$pin = '';
if ($delivery && !empty($_SESSION['pin_reveal']) && (int) $_SESSION['pin_reveal']['id'] === $selectedId) {
    $pin = $_SESSION['pin_reveal']['pin'];
    unset($_SESSION['pin_reveal']);
}

$pageTitle = 'Dispatcher';
$active = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="wrap">
    <div class="page-head">
        <div>
            <h1>Dispatcher</h1>
            <p class="sub">Book parcels, assign riders and check delivery progress.</p>
        </div>
        <a class="btn btn-primary" href="#new-delivery">New delivery</a>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-error" role="alert">
            <?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="section">
        <div class="grid grid-4">
            <div class="stat"><div><div class="stat-value"><?= $total ?></div><div class="stat-label">All deliveries</div></div></div>
            <div class="stat"><div><div class="stat-value"><?= $activeCount ?></div><div class="stat-label">In progress</div></div></div>
            <div class="stat"><div><div class="stat-value"><?= $counts['pending'] ?></div><div class="stat-label">Waiting for rider</div></div></div>
            <div class="stat"><div><div class="stat-value"><?= $counts['delivered'] ?></div><div class="stat-label">Delivered</div></div></div>
        </div>
    </section>

    <?php if ($delivery): ?>
        <section class="section" id="delivery-details">
            <div class="page-head">
                <div><p class="sub">Delivery details</p><h2 class="cell-code"><?= e($delivery['tracking_code']) ?></h2></div>
                <span class="status-pill <?= e(status_class($delivery['status'])) ?>"><?= e(status_label($delivery['status'])) ?></span>
            </div>
            <?php if ($pin !== ''): ?>
                <div class="pin-display">
                    <strong>Give this handover PIN to the customer: <span class="digits"><?= e($pin) ?></span></strong>
                    <p>This PIN is shown once. The rider enters it when the parcel is handed over.</p>
                </div>
            <?php endif; ?>
            <div class="detail-grid">
                <div class="stack">
                    <div class="card">
                        <div class="card-head"><h3>Delivery information</h3></div>
                        <div class="card-body info-grid">
                            <div class="info-block"><h4>Sender</h4><p><?= e($delivery['sender_name']) ?><br><?= e($delivery['sender_phone']) ?></p></div>
                            <div class="info-block"><h4>Recipient</h4><p><?= e($delivery['recipient_name']) ?><br><?= e($delivery['recipient_phone']) ?></p></div>
                            <div class="info-block"><h4>Pickup</h4><p><?= e($delivery['pickup_address']) ?></p></div>
                            <div class="info-block"><h4>Drop-off</h4><p><?= e($delivery['dropoff_address']) ?></p></div>
                            <div class="info-block"><h4>Parcel</h4><p><?= e($delivery['parcel_description']) ?></p></div>
                            <div class="info-block"><h4>Rider</h4><p><?= e($delivery['rider_name'] ?? 'Not assigned') ?></p></div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-head"><h3>Delivery timeline</h3></div>
                        <div class="card-body">
                            <?php if (!$events): ?>
                                <p class="muted">No updates have been recorded.</p>
                            <?php else: ?>
                                <ul class="timeline">
                                    <?php foreach ($events as $index => $event): ?>
                                        <li class="tl-item<?= $index === 0 ? ' is-latest' : '' ?>">
                                            <span class="tl-dot"></span>
                                            <div class="tl-body">
                                                <div class="tl-top"><strong><?= e(status_label($event['status'])) ?></strong><span class="tl-time"><?= e(fmt_datetime($event['created_at'])) ?></span></div>
                                                <p><?= e($event['note']) ?></p>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <aside class="stack">
                    <?php if ($delivery['status'] !== 'delivered'): ?>
                        <div class="card">
                            <div class="card-head"><h3>Assign a rider</h3></div>
                            <div class="card-body">
                                <form method="post" action="dashboard.php?id=<?= (int) $delivery['id'] ?>#delivery-details">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="assign">
                                    <input type="hidden" name="delivery_id" value="<?= (int) $delivery['id'] ?>">
                                    <div class="field">
                                        <label class="label" for="rider_id">Rider</label>
                                        <select class="select" id="rider_id" name="rider_id" required>
                                            <option value="">Choose a rider</option>
                                            <?php foreach ($riders as $rider): ?>
                                                <option value="<?= (int) $rider['id'] ?>" <?= (int) $delivery['rider_id'] === (int) $rider['id'] ? 'selected' : '' ?>><?= e($rider['full_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <button class="btn btn-primary" type="submit">Save rider</button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="card"><div class="card-body">
                        <h3>Customer tracking</h3>
                        <p>Share this tracking code:</p>
                        <strong class="cell-code"><?= e($delivery['tracking_code']) ?></strong>
                        <p><a href="index.php?code=<?= e($delivery['tracking_code']) ?>">Open public tracking page</a></p>
                    </div></div>
                </aside>
            </div>
        </section>
    <?php endif; ?>

    <section class="section" id="new-delivery">
        <div class="card">
            <div class="card-head"><div><h2>Book a delivery</h2><p class="small muted">The tracking code is generated automatically.</p></div></div>
            <form method="post" action="dashboard.php#new-delivery">
                <div class="card-body">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create">
                    <fieldset>
                        <legend>Sender</legend>
                        <div class="form-grid">
                            <div class="field"><label class="label" for="sender_name">Name</label><input class="input" id="sender_name" name="sender_name" value="<?= e($form['sender_name']) ?>" required></div>
                            <div class="field"><label class="label" for="sender_phone">Phone</label><input class="input" id="sender_phone" name="sender_phone" type="tel" inputmode="tel" data-phone value="<?= e($form['sender_phone']) ?>" required></div>
                            <div class="field span-2"><label class="label" for="pickup_address">Pickup address</label><input class="input" id="pickup_address" name="pickup_address" value="<?= e($form['pickup_address']) ?>" required></div>
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend>Recipient</legend>
                        <div class="form-grid">
                            <div class="field"><label class="label" for="recipient_name">Name</label><input class="input" id="recipient_name" name="recipient_name" value="<?= e($form['recipient_name']) ?>" required></div>
                            <div class="field"><label class="label" for="recipient_phone">Phone</label><input class="input" id="recipient_phone" name="recipient_phone" type="tel" inputmode="tel" data-phone value="<?= e($form['recipient_phone']) ?>" required></div>
                            <div class="field span-2"><label class="label" for="dropoff_address">Drop-off address</label><input class="input" id="dropoff_address" name="dropoff_address" value="<?= e($form['dropoff_address']) ?>" required></div>
                        </div>
                    </fieldset>
                    <div class="field"><label class="label" for="parcel_description">Parcel description</label><input class="input" id="parcel_description" name="parcel_description" value="<?= e($form['parcel_description']) ?>" required></div>
                    <div class="form-actions"><button class="btn btn-primary" type="submit">Create delivery</button></div>
                </div>
            </form>
        </div>
    </section>

    <section class="section" id="delivery-list">
        <div class="page-head"><div><h2>Deliveries</h2><p class="sub"><?= count($deliveries) ?> matching records</p></div></div>
        <div class="card">
            <div class="card-body">
                <form class="filters" method="get" action="dashboard.php#delivery-list">
                    <div class="field"><label class="label" for="search">Search code or recipient</label><input class="input" id="search" name="search" value="<?= e($search) ?>" placeholder="TRK-123ABC or name"></div>
                    <div class="field"><label class="label" for="status">Status</label><select class="select" id="status" name="status"><option value="">All statuses</option><?php foreach (statuses() as $key => $label): ?><option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
                    <div class="field"><label class="label" for="rider">Rider</label><select class="select" id="rider" name="rider"><option value="">All riders</option><?php foreach ($riders as $option): ?><option value="<?= (int) $option['id'] ?>" <?= $riderFilter === (string) $option['id'] ? 'selected' : '' ?>><?= e($option['full_name']) ?></option><?php endforeach; ?></select></div>
                    <div class="field filters-actions"><div class="form-actions"><button class="btn btn-primary" type="submit">Filter</button><a class="btn btn-ghost" href="dashboard.php#delivery-list">Clear</a></div></div>
                </form>
            </div>
            <?php if (!$deliveries): ?>
                <div class="empty"><strong>No deliveries found</strong>Try another search or book a delivery above.</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Code</th><th>Recipient</th><th>Destination</th><th>Rider</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($deliveries as $row): ?>
                            <tr>
                                <td><a class="cell-code" href="dashboard.php?id=<?= (int) $row['id'] ?>#delivery-details"><?= e($row['tracking_code']) ?></a></td>
                                <td><?= e($row['recipient_name']) ?></td>
                                <td><?= e(mask_address($row['dropoff_address'])) ?></td>
                                <td><?= e($row['rider_name'] ?? 'Not assigned') ?></td>
                                <td><span class="status-pill <?= e(status_class($row['status'])) ?>"><?= e(status_label($row['status'])) ?></span></td>
                                <td><a class="btn btn-outline btn-sm" href="dashboard.php?id=<?= (int) $row['id'] ?>#delivery-details">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
