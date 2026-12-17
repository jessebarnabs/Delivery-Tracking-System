<?php
// Common helpers used by the TrackIt pages.

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect($page)
{
    header('Location: ' . $page);
    exit;
}

function post($name)
{
    return trim($_POST[$name] ?? '');
}

function query($name)
{
    return trim($_GET[$name] ?? '');
}

function csrf_field()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function csrf_verify()
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        http_response_code(403);
        exit('Please reload the page and try again.');
    }
}

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in()
{
    return isset($_SESSION['user']['id']);
}

function require_login()
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function require_role($role)
{
    require_login();
    if ($_SESSION['user']['role'] !== $role) {
        http_response_code(403);
        exit('You do not have permission to open this page.');
    }
}

function login_user($user)
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

function logout_user()
{
    $_SESSION = [];
    session_destroy();
}

function flash_set($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get()
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $message = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $message;
}

function statuses()
{
    return [
        'pending' => 'Awaiting rider',
        'assigned' => 'Rider assigned',
        'picked_up' => 'Picked up',
        'in_transit' => 'In transit',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
    ];
}

function status_label($status)
{
    return statuses()[$status] ?? $status;
}

function status_class($status)
{
    $classes = [
        'pending' => 'st-pending',
        'assigned' => 'st-assigned',
        'picked_up' => 'st-picked',
        'in_transit' => 'st-transit',
        'out_for_delivery' => 'st-out',
        'delivered' => 'st-delivered',
    ];
    return $classes[$status] ?? 'st-pending';
}

function next_rider_status($status)
{
    $next = [
        'assigned' => 'picked_up',
        'picked_up' => 'in_transit',
        'in_transit' => 'out_for_delivery',
        'out_for_delivery' => 'delivered',
    ];
    return $next[$status] ?? null;
}

function rider_action_label($status)
{
    $labels = [
        'assigned' => 'Confirm pickup',
        'picked_up' => 'Mark in transit',
        'in_transit' => 'Out for delivery',
        'out_for_delivery' => 'Complete delivery',
    ];
    return $labels[$status] ?? 'Update';
}

function default_note($status)
{
    $notes = [
        'pending' => 'Delivery booked.',
        'assigned' => 'A rider has been assigned.',
        'picked_up' => 'Parcel picked up from the sender.',
        'in_transit' => 'Parcel is on the way.',
        'out_for_delivery' => 'Rider is delivering the parcel.',
        'delivered' => 'Parcel handed over and confirmed with the customer PIN.',
    ];
    return $notes[$status] ?? 'Status updated.';
}

function tracking_steps()
{
    return [
        'pending' => 'Booked',
        'picked_up' => 'Picked up',
        'in_transit' => 'In transit',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
    ];
}

function step_index($status)
{
    $steps = [
        'pending' => 0,
        'assigned' => 0,
        'picked_up' => 1,
        'in_transit' => 2,
        'out_for_delivery' => 3,
        'delivered' => 4,
    ];
    return $steps[$status] ?? 0;
}

// Save the new status and its timeline entry together.
function update_delivery_status($deliveryId, $status, $note, $userId)
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        if ($status === 'delivered') {
            $stmt = $pdo->prepare('UPDATE deliveries SET status = ?, delivered_at = NOW() WHERE id = ?');
            $stmt->execute([$status, $deliveryId]);
        } else {
            $stmt = $pdo->prepare('UPDATE deliveries SET status = ? WHERE id = ?');
            $stmt->execute([$status, $deliveryId]);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO delivery_events (delivery_id, status, note, created_by) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$deliveryId, $status, $note, $userId]);
        $pdo->commit();
    } catch (Exception $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function generate_tracking_code()
{
    $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $check = db()->prepare('SELECT id FROM deliveries WHERE tracking_code = ?');

    do {
        $code = 'TRK-';
        for ($i = 0; $i < 6; $i++) {
            $code .= $letters[random_int(0, strlen($letters) - 1)];
        }
        $check->execute([$code]);
    } while ($check->fetch());

    return $code;
}

function generate_pin()
{
    return (string) random_int(1000, 9999);
}

function fmt_datetime($value)
{
    return $value ? date('d M Y, H:i', strtotime($value)) : '—';
}

function fmt_date($value)
{
    return $value ? date('d M Y', strtotime($value)) : '—';
}

function time_ago($value)
{
    if (!$value) {
        return '—';
    }
    $minutes = floor((time() - strtotime($value)) / 60);
    if ($minutes < 1) return 'just now';
    if ($minutes < 60) return $minutes . ' min ago';
    $hours = floor($minutes / 60);
    if ($hours < 24) return $hours . ' hr ago';
    $days = floor($hours / 24);
    if ($days < 7) return $days . ' day' . ($days === 1 ? '' : 's') . ' ago';
    return fmt_date($value);
}

function mask_name($name)
{
    $parts = explode(' ', trim($name));
    if (count($parts) < 2) return $name;
    return $parts[0] . ' ' . strtoupper(substr($parts[1], 0, 1)) . '.';
}

function mask_phone($phone)
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (strlen($digits) < 7) return '•••••';
    return substr($digits, 0, 3) . '•••' . substr($digits, -2);
}

function mask_address($address)
{
    $parts = array_map('trim', explode(',', $address));
    if (count($parts) <= 2) return implode(', ', $parts);
    return implode(', ', array_slice($parts, -2));
}

function rider_list()
{
    return db()->query("SELECT id, full_name FROM users WHERE role = 'rider' AND is_active = 1 ORDER BY full_name")
        ->fetchAll();
}
