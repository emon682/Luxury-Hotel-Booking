<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    session_start();
}

/* ---------- Output / URL helpers ---------- */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function money($value): string
{
    return CURRENCY . number_format((float)$value, 2);
}

function fdate($value, string $format = 'd M Y'): string
{
    return $value ? date($format, strtotime($value)) : '-';
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every script that handles POST requests. */
function csrf_check(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = $_POST['csrf'] ?? '';
        if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
            http_response_code(419);
            die('Security check failed (invalid CSRF token). Go back, refresh the page and try again.');
        }
    }
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Authentication / authorization ---------- */
function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function home_for_role(string $role): string
{
    switch ($role) {
        case 'admin':    return 'admin/dashboard.php';
        case 'staff':    return 'staff/dashboard.php';
        default:         return 'customer/dashboard.php';
    }
}

function require_login(): void
{
    if (!is_logged_in()) {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
            $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        }
        flash('warning', 'Please log in to continue.');
        redirect('auth/login.php');
    }
}

/** Allow only the given roles; everyone else is sent back to their own home. */
function require_role(string ...$roles): array
{
    require_login();
    $user = auth_user();
    if (!in_array($user['role'], $roles, true)) {
        flash('danger', 'You do not have permission to access that page.');
        redirect(home_for_role($user['role']));
    }
    return $user;
}

function is_admin(): bool
{
    return (auth_user()['role'] ?? '') === 'admin';
}

function is_staff_role(): bool
{
    return (auth_user()['role'] ?? '') === 'staff';
}

/** Builds the session profile after login or registration. */
function login_user(array $u): void
{
    session_regenerate_id(true);
    $pdo = db();
    $profileId = null;
    $name = $u['username'];
    if ($u['role'] === 'customer') {
        $st = $pdo->prepare('SELECT customer_id, full_name FROM customers WHERE user_id = ?');
        $st->execute([$u['user_id']]);
        if ($r = $st->fetch()) {
            $profileId = (int)$r['customer_id'];
            $name = $r['full_name'];
        }
    } elseif ($u['role'] === 'staff') {
        $st = $pdo->prepare('SELECT staff_id, full_name FROM staff WHERE user_id = ?');
        $st->execute([$u['user_id']]);
        if ($r = $st->fetch()) {
            $profileId = (int)$r['staff_id'];
            $name = $r['full_name'];
        }
    } else {
        $name = 'Administrator';
    }
    $_SESSION['user'] = [
        'user_id'    => (int)$u['user_id'],
        'username'   => $u['username'],
        'email'      => $u['email'],
        'role'       => $u['role'],
        'profile_id' => $profileId,
        'name'       => $name,
    ];
}

/* ---------- Validation helpers ---------- */
function post(string $key, string $default = ''): string
{
    return trim((string)($_POST[$key] ?? $default));
}

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function valid_phone(string $p): bool
{
    return (bool)preg_match('/^[0-9+\-\s()]{7,20}$/', $p);
}

function password_errors(string $pw): ?string
{
    if (strlen($pw) < 8) return 'Password must be at least 8 characters long.';
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
        return 'Password must contain letters and numbers.';
    }
    return null;
}

/* ---------- Business logic ---------- */
const ACTIVE_STATUSES = ['Pending', 'Confirmed', 'Checked-in'];

function nights(string $in, string $out): int
{
    return (int)(new DateTime($in))->diff(new DateTime($out))->days;
}

/** True when no active booking overlaps [in, out) for the room. */
function room_is_free(PDO $pdo, int $roomId, string $in, string $out, int $excludeBookingId = 0, bool $lock = false): bool
{
    $sql = "SELECT COUNT(*) FROM bookings
            WHERE room_id = ? AND booking_id <> ?
              AND booking_status IN ('Pending','Confirmed','Checked-in')
              AND check_in_date < ? AND check_out_date > ?";
    if ($lock) {
        // Lock the overlapping rows inside a transaction to avoid double booking.
        $sql = str_replace('COUNT(*)', 'booking_id', $sql) . ' FOR UPDATE';
        $st = $pdo->prepare($sql);
        $st->execute([$roomId, $excludeBookingId, $out, $in]);
        return $st->fetch() === false;
    }
    $st = $pdo->prepare($sql);
    $st->execute([$roomId, $excludeBookingId, $out, $in]);
    return (int)$st->fetchColumn() === 0;
}

/** Recalculate and store total_amount = room charge + services subtotal. */
function recalc_booking_total(PDO $pdo, int $bookingId): float
{
    $st = $pdo->prepare('SELECT b.check_in_date, b.check_out_date, r.price_per_night
                         FROM bookings b JOIN rooms r ON r.room_id = b.room_id
                         WHERE b.booking_id = ?');
    $st->execute([$bookingId]);
    $b = $st->fetch();
    if (!$b) return 0.0;
    $room = nights($b['check_in_date'], $b['check_out_date']) * (float)$b['price_per_night'];
    $st = $pdo->prepare('SELECT COALESCE(SUM(subtotal),0) FROM booking_services WHERE booking_id = ?');
    $st->execute([$bookingId]);
    $total = round($room + (float)$st->fetchColumn(), 2);
    $pdo->prepare('UPDATE bookings SET total_amount = ? WHERE booking_id = ?')->execute([$total, $bookingId]);
    return $total;
}

function booking_paid(PDO $pdo, int $bookingId): float
{
    $st = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking_id = ? AND payment_status = 'Paid'");
    $st->execute([$bookingId]);
    return (float)$st->fetchColumn();
}

/** Keeps rooms.status consistent with check-in / check-out events. */
function sync_room_status(PDO $pdo, int $roomId): void
{
    $st = $pdo->prepare('SELECT status FROM rooms WHERE room_id = ?');
    $st->execute([$roomId]);
    $status = $st->fetchColumn();
    if ($status === 'Maintenance' || $status === false) return;
    $st = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND booking_status = 'Checked-in'");
    $st->execute([$roomId]);
    $new = ((int)$st->fetchColumn() > 0) ? 'Occupied' : 'Available';
    $pdo->prepare('UPDATE rooms SET status = ? WHERE room_id = ?')->execute([$new, $roomId]);
}

function booking_badge(string $s): string
{
    $map = ['Pending' => 'warning text-dark', 'Confirmed' => 'primary', 'Checked-in' => 'success',
            'Checked-out' => 'secondary', 'Cancelled' => 'danger'];
    return '<span class="badge bg-' . ($map[$s] ?? 'light text-dark') . '">' . e($s) . '</span>';
}

function status_badge(string $s): string
{
    $map = ['Available' => 'success', 'Occupied' => 'danger', 'Maintenance' => 'warning text-dark',
            'Paid' => 'success', 'Pending' => 'warning text-dark', 'Failed' => 'danger',
            'Refunded' => 'info text-dark', 'Unavailable' => 'secondary'];
    return '<span class="badge bg-' . ($map[$s] ?? 'light text-dark') . '">' . e($s) . '</span>';
}

function room_icon(string $type): string
{
    $map = ['Single' => 'fa-bed', 'Double' => 'fa-bed', 'Deluxe' => 'fa-couch',
            'Suite' => 'fa-crown', 'Presidential Suite' => 'fa-gem', 'Family Room' => 'fa-people-roof'];
    return $map[$type] ?? 'fa-door-open';
}

function room_gradient(string $type): string
{
    $map = [
        'Single' => 'linear-gradient(135deg,#27496d,#486b8f)',
        'Double' => 'linear-gradient(135deg,#1b3a5f,#3f6ea0)',
        'Deluxe' => 'linear-gradient(135deg,#142a4a,#6a5a2e)',
        'Suite'  => 'linear-gradient(135deg,#0b1f3a,#8a6d2a)',
        'Presidential Suite' => 'linear-gradient(135deg,#07142a,#c9a14a)',
        'Family Room' => 'linear-gradient(135deg,#2c4a52,#5f8a8b)',
    ];
    return $map[$type] ?? 'linear-gradient(135deg,#0b1f3a,#3b5b8a)';
}

const ROOM_TYPES    = ['Single', 'Double', 'Deluxe', 'Suite', 'Presidential Suite', 'Family Room'];
const ROOM_STATUSES = ['Available', 'Occupied', 'Maintenance'];
const BOOKING_STATUSES = ['Pending', 'Confirmed', 'Checked-in', 'Checked-out', 'Cancelled'];
const PAYMENT_METHODS  = ['Cash', 'Card', 'Bank Transfer'];
const PAYMENT_STATUSES = ['Paid', 'Pending', 'Failed', 'Refunded'];

/** Allowed booking status transitions. */
function allowed_next_statuses(string $current): array
{
    $map = [
        'Pending'     => ['Confirmed', 'Cancelled'],
        'Confirmed'   => ['Checked-in', 'Cancelled'],
        'Checked-in'  => ['Checked-out'],
        'Checked-out' => [],
        'Cancelled'   => [],
    ];
    return $map[$current] ?? [];
}

/**
 * Staff may only work with bookings assigned to them or not yet assigned.
 * Admins may access everything.
 */
function staff_can_access_booking(array $booking): bool
{
    $u = auth_user();
    if (!$u) return false;
    if ($u['role'] === 'admin') return true;
    if ($u['role'] !== 'staff') return false;
    return $booking['staff_id'] === null || (int)$booking['staff_id'] === (int)$u['profile_id'];
}

function load_booking(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT b.*, c.full_name AS customer_name, c.email AS customer_email, c.phone AS customer_phone,
            c.address AS customer_address, c.identification_number,
            r.room_number, r.room_type, r.price_per_night, r.capacity, r.status AS room_status,
            s.full_name AS staff_name
        FROM bookings b
        JOIN customers c ON c.customer_id = b.customer_id
        JOIN rooms r ON r.room_id = b.room_id
        LEFT JOIN staff s ON s.staff_id = b.staff_id
        WHERE b.booking_id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

/* ============================================================
 *  Presentation helpers (added in the upgrade).
 *  Everything below is derived from existing columns - no database changes are required.
 * ============================================================ */

function room_slug(string $text): string
{
    return trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');
}

/**
 * Picture for a room. Drop your own photos into assets/img/rooms/ and they are used automatically:
 *   room-<room number>.jpg   (one specific room, e.g. room-101.jpg)  or
 *   <type>.jpg               (a whole category, e.g. suite.jpg, presidential-suite.jpg)
 * Supported: jpg, jpeg, webp, png. Falls back to the bundled illustration.
 */
function room_image(string $type, string $roomNumber = ''): string
{
    $dir = __DIR__ . '/../assets/img/rooms/';
    $names = [];
    if ($roomNumber !== '') $names[] = 'room-' . room_slug($roomNumber);
    $names[] = room_slug($type);
    foreach ($names as $name) {
        if ($name === '' || $name === 'room-') continue;
        foreach (['jpg', 'jpeg', 'webp', 'png', 'svg'] as $ext) {
            if (is_file($dir . $name . '.' . $ext)) {
                return url('assets/img/rooms/' . $name . '.' . $ext);
            }
        }
    }
    return url('assets/img/rooms/double.svg');
}

function room_tagline(string $type): string
{
    $map = [
        'Single' => 'Smart, compact comfort for solo travellers',
        'Double' => 'Bright and relaxed for couples and friends',
        'Deluxe' => 'Extra space, extra comfort, a view to enjoy',
        'Suite' => 'A separate living area and a touch of luxury',
        'Presidential Suite' => 'Our signature residence, with butler service',
        'Family Room' => 'Room for everyone, with a kids corner',
    ];
    return $map[$type] ?? 'Comfort designed around you';
}

/** [icon, label] pairs shown on room cards and the room detail page. */
function room_facilities(string $type, int $capacity = 0): array
{
    $base = [['fa-wifi', 'Free Wi-Fi'], ['fa-snowflake', 'Air conditioning'], ['fa-tv', 'Smart TV'], ['fa-bath', 'Private bathroom']];
    $extra = [
        'Single' => [['fa-laptop', 'Work desk'], ['fa-mug-hot', 'Tea & coffee set']],
        'Double' => [['fa-bed', 'King / twin bed'], ['fa-couch', 'Seating area']],
        'Deluxe' => [['fa-bath', 'Bathtub'], ['fa-mug-hot', 'Espresso machine'], ['fa-city', 'City view']],
        'Suite' => [['fa-couch', 'Separate living area'], ['fa-hot-tub-person', 'Jacuzzi'], ['fa-martini-glass-citrus', 'Lounge access'], ['fa-utensils', 'Breakfast included']],
        'Presidential Suite' => [['fa-bell-concierge', 'Butler service'], ['fa-sun', 'Private terrace'], ['fa-door-open', 'Three bedrooms'], ['fa-hot-tub-person', 'Jacuzzi']],
        'Family Room' => [['fa-bed', 'Two queen beds'], ['fa-child', 'Kids corner'], ['fa-people-roof', 'Family friendly']],
    ];
    $list = array_merge($base, $extra[$type] ?? []);
    if ($capacity > 0) array_unshift($list, ['fa-user-group', 'Up to ' . $capacity . ' guest' . ($capacity > 1 ? 's' : '')]);
    return $list;
}

/** Payment state of a booking derived from its total and its "Paid" payments. */
function payment_state(float $total, float $paid, string $bookingStatus = ''): array
{
    if ($bookingStatus === 'Cancelled') return ['Cancelled', 'secondary'];
    if ($total > 0 && $paid + 0.005 >= $total) return ['Paid in full', 'success'];
    if ($paid > 0) return ['Partially paid', 'warning text-dark'];
    return ['Unpaid', 'danger'];
}

function payment_badge(float $total, float $paid, string $bookingStatus = ''): string
{
    [$label, $cls] = payment_state($total, $paid, $bookingStatus);
    return '<span class="badge bg-' . $cls . '">' . e($label) . '</span>';
}

/** Visual stay progress: Pending > Confirmed > Checked-in > Checked-out (or Cancelled). */
function booking_stepper(string $status): string
{
    if ($status === 'Cancelled') {
        return '<div class="stepper stepper-cancelled"><div class="step done"><span class="dot"><i class="fa-solid fa-ban"></i></span><span class="lbl">Cancelled</span></div></div>';
    }
    $steps = ['Pending' => 'fa-hourglass-half', 'Confirmed' => 'fa-thumbs-up', 'Checked-in' => 'fa-key', 'Checked-out' => 'fa-suitcase-rolling'];
    $keys = array_keys($steps);
    $current = array_search($status, $keys, true);
    if ($current === false) $current = 0;
    $html = '<div class="stepper">';
    foreach ($keys as $i => $label) {
        $cls = $i < $current ? 'done' : ($i === $current ? 'current' : '');
        $icon = $i < $current ? 'fa-check' : $steps[$label];
        $html .= '<div class="step ' . $cls . '"><span class="dot"><i class="fa-solid ' . $icon . '"></i></span><span class="lbl">' . e($label) . '</span></div>';
    }
    return $html . '</div>';
}

/** Month grids showing which nights of a room are already reserved (next $months months). */
function availability_calendar(PDO $pdo, int $roomId, int $months = 2): string
{
    $start = new DateTime('first day of this month 00:00:00');
    $end = (clone $start)->modify('+' . $months . ' months');
    $st = $pdo->prepare("SELECT check_in_date, check_out_date FROM bookings
        WHERE room_id = ? AND booking_status IN ('Pending','Confirmed','Checked-in')
          AND check_in_date < ? AND check_out_date > ?");
    $st->execute([$roomId, $end->format('Y-m-d'), $start->format('Y-m-d')]);
    $busy = [];
    foreach ($st->fetchAll() as $b) {
        $d = new DateTime($b['check_in_date']);
        $last = new DateTime($b['check_out_date']);
        while ($d < $last) {
            $busy[$d->format('Y-m-d')] = true;
            $d->modify('+1 day');
        }
    }
    $today = date('Y-m-d');
    $html = '<div class="row g-3">';
    for ($m = 0; $m < $months; $m++) {
        $first = (clone $start)->modify('+' . $m . ' months');
        $daysInMonth = (int)$first->format('t');
        $offset = (int)$first->format('N') - 1; // Monday = 0
        $html .= '<div class="col-md-6"><div class="cal"><div class="cal-title">' . e($first->format('F Y')) . '</div><div class="cal-grid">';
        foreach (['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $h) {
            $html .= '<span class="cal-h">' . $h . '</span>';
        }
        for ($i = 0; $i < $offset; $i++) {
            $html .= '<span></span>';
        }
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $key = $first->format('Y-m-') . str_pad((string)$day, 2, '0', STR_PAD_LEFT);
            $cls = 'cal-d ' . ($key < $today ? 'past' : (isset($busy[$key]) ? 'busy' : 'free'));
            if ($key === $today) $cls .= ' today';
            $html .= '<span class="' . $cls . '">' . $day . '</span>';
        }
        $html .= '</div></div></div>';
    }
    return $html . '</div>';
}

/** Safe ORDER BY fragments for list pages (whitelist - never interpolate user input). */
function room_sort_options(): array
{
    return [
        'price_asc'  => ['Price: low to high', 'price_per_night ASC, room_number ASC'],
        'price_desc' => ['Price: high to low', 'price_per_night DESC, room_number ASC'],
        'capacity'   => ['Capacity: largest first', 'capacity DESC, price_per_night ASC'],
        'number'     => ['Room number', 'room_number ASC'],
    ];
}

require_once __DIR__ . '/components.php';

/* ============================================================
 *  Guest reviews (added feature)
 *  The `reviews` table is created automatically the first time it is needed,
 *  using CREATE TABLE IF NOT EXISTS. Nothing existing is changed or dropped,
 *  so no SQL import is required. (database/reviews_migration.sql does the same
 *  thing by hand and is optional.)
 * ============================================================ */

/** Makes sure the reviews table exists. Returns false if it could not be created (pages then simply hide reviews). */
function ensure_reviews_table(PDO $pdo): bool
{
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS reviews (
            review_id   INT AUTO_INCREMENT PRIMARY KEY,
            booking_id  INT           NOT NULL,
            customer_id INT           NOT NULL,
            room_id     INT           NOT NULL,
            rating      TINYINT       NOT NULL,
            comment     VARCHAR(1000) NULL,
            is_visible  TINYINT(1)    NOT NULL DEFAULT 1,
            created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_reviews_booking (booking_id),
            KEY idx_reviews_room (room_id),
            KEY idx_reviews_customer (customer_id),
            CONSTRAINT fk_reviews_booking  FOREIGN KEY (booking_id)  REFERENCES bookings(booking_id)   ON DELETE CASCADE,
            CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE,
            CONSTRAINT fk_reviews_room     FOREIGN KEY (room_id)     REFERENCES rooms(room_id)         ON DELETE CASCADE
        ) ENGINE=InnoDB");
        $ready = true;
    } catch (PDOException $ex) {
        $ready = false;
    }
    return $ready;
}

/** Star icons for a rating from 0 to 5 (supports half stars). */
function stars_html(float $rating, bool $showNumber = false): string
{
    $html = '<span class="stars" title="' . e(number_format($rating, 1)) . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i - 0.25) $cls = 'fa-solid fa-star';
        elseif ($rating >= $i - 0.75) $cls = 'fa-solid fa-star-half-stroke';
        else $cls = 'fa-regular fa-star';
        $html .= '<i class="' . $cls . '"></i>';
    }
    $html .= '</span>';
    if ($showNumber) $html .= ' <strong>' . e(number_format($rating, 1)) . '</strong>';
    return $html;
}

/** "Sarah Johnson" -> "Sarah J." (reviews show a short name for privacy). */
function short_name(string $fullName): string
{
    $parts = preg_split('/\s+/', trim($fullName));
    if (!$parts || $parts[0] === '') return 'Guest';
    return count($parts) > 1 ? $parts[0] . ' ' . mb_substr(end($parts), 0, 1) . '.' : $parts[0];
}

/** Average rating and number of visible reviews. $roomId = 0 means the whole hotel. */
function review_stats(PDO $pdo, int $roomId = 0): array
{
    if (!ensure_reviews_table($pdo)) return ['avg' => 0.0, 'cnt' => 0];
    $sql = 'SELECT AVG(rating) AS a, COUNT(*) AS c FROM reviews WHERE is_visible = 1';
    $params = [];
    if ($roomId > 0) { $sql .= ' AND room_id = ?'; $params[] = $roomId; }
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return ['avg' => (float)($row['a'] ?? 0), 'cnt' => (int)($row['c'] ?? 0)];
}

/** Latest visible reviews (with a short customer name and the room they stayed in). */
function latest_reviews(PDO $pdo, int $roomId = 0, int $limit = 6): array
{
    if (!ensure_reviews_table($pdo)) return [];
    $sql = 'SELECT rv.rating, rv.comment, rv.created_at, c.full_name, r.room_type, r.room_number
            FROM reviews rv
            JOIN customers c ON c.customer_id = rv.customer_id
            JOIN rooms r ON r.room_id = rv.room_id
            WHERE rv.is_visible = 1';
    $params = [];
    if ($roomId > 0) { $sql .= ' AND rv.room_id = ?'; $params[] = $roomId; }
    $sql .= ' ORDER BY rv.created_at DESC, rv.review_id DESC LIMIT ' . max(1, $limit); // $limit is an int
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}
