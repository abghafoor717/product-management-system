<?php
// Procedural PHP configuration and reusable helper functions.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

mysqli_report(MYSQLI_REPORT_OFF);

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'product_management_system';

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$conn) {
    die('Database connection failed. Check config.php and make sure MySQL is running.');
}
mysqli_set_charset($conn, 'utf8mb4');

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect_to($url) {
    header('Location: ' . $url);
    exit;
}

function db_rows($sql, $types = '', $params = array()) {
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return array();
    }
    if ($types !== '' && count($params) > 0) {
        $bind = array($types);
        foreach ($params as $key => $value) {
            $bind[] = &$params[$key];
        }
        call_user_func_array('mysqli_stmt_bind_param', array_merge(array($stmt), $bind));
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = array();
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        mysqli_free_result($result);
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function db_one($sql, $types = '', $params = array()) {
    $rows = db_rows($sql, $types, $params);
    return count($rows) ? $rows[0] : null;
}

function db_exec($sql, $types = '', $params = array()) {
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return false;
    }
    if ($types !== '' && count($params) > 0) {
        $bind = array($types);
        foreach ($params as $key => $value) {
            $bind[] = &$params[$key];
        }
        call_user_func_array('mysqli_stmt_bind_param', array_merge(array($stmt), $bind));
    }
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function db_insert_id() {
    global $conn;
    return mysqli_insert_id($conn);
}

function db_count($sql, $types = '', $params = array()) {
    $row = db_one($sql, $types, $params);
    return $row ? (int)array_values($row)[0] : 0;
}

function profile_image_upload($field = 'profile_image') {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return array('uploaded' => false, 'path' => null, 'error' => '');
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return array('uploaded' => false, 'path' => null, 'error' => 'The profile image could not be uploaded.');
    }

    $image_info = getimagesize($_FILES[$field]['tmp_name']);
    if ($image_info === false) {
        return array('uploaded' => false, 'path' => null, 'error' => 'Please choose a valid image file.');
    }

    $mime_types = array(
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    );
    $mime = isset($image_info['mime']) ? $image_info['mime'] : '';

    if (!isset($mime_types[$mime])) {
        return array('uploaded' => false, 'path' => null, 'error' => 'Use a JPG, PNG, GIF or WEBP image.');
    }

    $directory = __DIR__ . '/uploads/profiles';
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        return array('uploaded' => false, 'path' => null, 'error' => 'The profile image folder could not be created.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $mime_types[$mime];
    $destination = $directory . '/' . $filename;

    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $destination)) {
        return array('uploaded' => false, 'path' => null, 'error' => 'The profile image could not be saved.');
    }

    return array('uploaded' => true, 'path' => 'uploads/profiles/' . $filename, 'error' => '');
}

function profile_image_delete($path) {
    if ($path && strpos($path, 'uploads/profiles/') === 0) {
        $full_path = __DIR__ . '/' . $path;
        if (is_file($full_path)) {
            unlink($full_path);
        }
    }
}

function csrf_field() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        $saved = isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : '';
        if (!$saved || !hash_equals($saved, $sent)) {
            http_response_code(419);
            exit('Invalid form token. Please go back and try again.');
        }
    }
}

function flash_set($message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function flash_show() {
    if (!empty($_SESSION['flash_message'])) {
        $type = isset($_SESSION['flash_type']) ? $_SESSION['flash_type'] : 'success';
        echo '<div class="alert ' . e($type) . '">' . e($_SESSION['flash_message']) . '</div>';
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    }
}

function require_login() {
    if (empty($_SESSION['user'])) {
        redirect_to('login.php');
    }
}

function require_admin() {
    require_login();
    if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        exit('You do not have permission to open this page.');
    }
}

function page_data($total, $page, $per_page) {
    $pages = max(1, (int)ceil($total / $per_page));
    $page = min(max(1, (int)$page), $pages);
    return array(
        'page' => $page,
        'pages' => $pages,
        'offset' => ($page - 1) * $per_page
    );
}

function pagination_links($page, $pages, $search = '') {
    echo '<nav class="pagination" aria-label="Pagination">';
    echo '<span>Page ' . (int)$page . ' of ' . (int)$pages . '</span><div class="page-links">';
    $base = '?search=' . urlencode($search) . '&page=';
    if ($page > 1) {
        echo '<a href="' . e($base . ($page - 1)) . '">‹ Previous</a>';
    }
    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    for ($i = $start; $i <= $end; $i++) {
        echo '<a class="' . ($i === $page ? 'active' : '') . '" href="' . e($base . $i) . '">' . $i . '</a>';
    }
    if ($page < $pages) {
        echo '<a href="' . e($base . ($page + 1)) . '">Next ›</a>';
    }
    echo '</div></nav>';
}
?>
