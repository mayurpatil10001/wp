<?php
// reseller_add_user_backend.php
session_start();
include(__DIR__ . "/../connection/connection.php"); // adjust path if needed

// helper -> safe POST string (prevents trim(null) warnings)
function post_str($k){
    return trim((string)($_POST[$k] ?? ''));
}

// quick responder for AJAX
function res($msg){
    echo $msg;
    exit;
}

// auth: only logged-in reseller
if (!isset($_SESSION['user_logged_in']) || empty($_SESSION['user_id'])) {
    res("❌ Not authorized (login required).");
}
$resellerId = (int)($_SESSION['user_id'] ?? 0);

// verify role == reseller (1)
$stmt = $conn->prepare("SELECT user_role FROM wa_user WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $resellerId);
$stmt->execute();
$r = $stmt->get_result();
$row = $r->fetch_assoc();
$stmt->close();
if (!$row || (int)$row['user_role'] !== 1) {
    res("❌ Unauthorized: only reseller can use this.");
}

// gather
$formType = post_str('form_type') ?: 'virtual';
$isEdit = isset($_POST['edit_user_id']) && is_numeric($_POST['edit_user_id']);
$editId = $isEdit ? (int)$_POST['edit_user_id'] : 0;

// file upload handler for DP
$uploadedImagePath = null;
if ($formType === 'dp' && !empty($_FILES['dp_image']) && $_FILES['dp_image']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['dp_image'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        res("❌ File upload error: " . $file['error']);
    }

    $allowedExts = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts)) res("❌ Invalid image format. Allowed: jpg,jpeg,png,gif,webp");

    $uploadDir = __DIR__ . "/../uploads/dp_images/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $newFile = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dest = $uploadDir . $newFile;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        res("❌ Failed to move uploaded file.");
    }
    // public relative path (adjust if your public root differs)
    $uploadedImagePath = "uploads/dp_images/" . $newFile;
}

// helpers: check that $targetId is under reseller (walk up parents)
function is_under_reseller($conn, $targetId, $resellerId) {
    $cur = (int)$targetId;
    while ($cur > 0) {
        $stmt = $conn->prepare("SELECT user_parent_id FROM wa_user WHERE user_id = ? LIMIT 1");
        $stmt->bind_param("i", $cur);
        $stmt->execute();
        $res = $stmt->get_result();
        $r = $res->fetch_assoc();
        $stmt->close();
        if (!$r) break;
        $parent = (int)$r['user_parent_id'];
        if ($parent === $resellerId) return true;
        if ($parent === 0) break;
        $cur = $parent;
    }
    return false;
}

// ---------- EDIT ----------
if ($isEdit) {
    // fetch target
    $stmt = $conn->prepare("SELECT user_id, user_parent_id, user_username FROM wa_user WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $res = $stmt->get_result();
    $target = $res->fetch_assoc();
    $stmt->close();
    if (!$target) res("❌ Edit failed: user not found.");

    // allow editing only if target is direct child OR somewhere under reseller
    if ((int)$target['user_parent_id'] !== $resellerId) {
        if (!is_under_reseller($conn, $editId, $resellerId)) {
            res("❌ You are not authorized to edit this user.");
        }
    }

    // collect fields
    $user_role = (int)($_POST['user_role'] ?? 0);
    $name = post_str('name');
    $company = post_str('company');
    $email = post_str('email');
    $city = post_str('city');
    $verified_name = post_str('verified_name'); // may be empty

    if ($name === '') res("❌ Name required.");
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) res("❌ Valid email required.");

    // username is readonly in edit in UI normally; but if changed, ensure uniqueness
    $new_username = post_str('user_username');
    if ($new_username !== '' && $new_username !== $target['user_username']) {
        $chk = $conn->prepare("SELECT user_id FROM wa_user WHERE user_username = ? LIMIT 1");
        $chk->bind_param("s", $new_username);
        $chk->execute();
        $cres = $chk->get_result();
        if ($cres && $cres->num_rows > 0) {
            $exists = $cres->fetch_assoc();
            if ((int)$exists['user_id'] !== $editId) {
                $chk->close();
                res("❌ Username already taken.");
            }
        }
        $chk->close();
    }

    // password: optional on edit
    $password = $_POST['user_password'] ?? '';
    $password_hash = null;
    if (!empty($password)) {
        if (strlen($password) < 4) res("❌ Password must be at least 4 characters.");
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
    }

    // build update SQL
    $sets = [];
    $types = '';
    $params = [];

    $sets[] = "user_role = ?"; $types .= 'i'; $params[] = $user_role;
    $sets[] = "user_name = ?"; $types .= 's'; $params[] = $name;
    $sets[] = "user_company = ?"; $types .= 's'; $params[] = $company;
    $sets[] = "user_email = ?"; $types .= 's'; $params[] = $email;
    $sets[] = "user_city = ?"; $types .= 's'; $params[] = $city;

    if ($formType === 'verified') {
        $sets[] = "verified_name = ?"; $types .= 's'; $params[] = $verified_name;
    }

    if ($uploadedImagePath !== null) {
        $sets[] = "dp_image = ?"; $types .= 's'; $params[] = $uploadedImagePath;
    }

    if ($password_hash !== null) {
        $sets[] = "user_password = ?"; $types .= 's'; $params[] = $password_hash;
    }

    // if username changed (rare), include it
    if ($new_username !== '' && $new_username !== $target['user_username']) {
        $sets[] = "user_username = ?"; $types .= 's'; $params[] = $new_username;
    }

    if (empty($sets)) res("❌ Nothing to update.");

    $sql = "UPDATE wa_user SET " . implode(", ", $sets) . " WHERE user_id = ?";
    $types .= 'i';
    $params[] = $editId;

    $stmt = $conn->prepare($sql);
    // dynamic bind
    $bind_names = [];
    $bind_names[] = $types;
    for ($i=0;$i<count($params);$i++){
        $bind_names[] = &$params[$i];
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);

    if ($stmt->execute()) {
        $stmt->close();
        res("✅ User updated successfully.");
    } else {
        $err = $stmt->error;
        $stmt->close();
        res("❌ Update failed: " . $err);
    }

} else {
    // ---------- CREATE ----------
    $username = post_str('user_username');
    $password = $_POST['user_password'] ?? '';
    $user_role = (int)($_POST['user_role'] ?? 0);
    $name = post_str('name');
    $company = post_str('company');
    $email = post_str('email');
    $city = post_str('city');
    $verified_name = post_str('verified_name');

    if ($username === '') res("❌ Username required.");
    if (empty($password) || strlen($password) < 4) res("❌ Password required (min 4 chars).");
    if ($name === '') res("❌ Name required.");
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) res("❌ Valid email required.");

    // check username uniqueness
    $chk = $conn->prepare("SELECT user_id FROM wa_user WHERE user_username = ? LIMIT 1");
    $chk->bind_param("s", $username);
    $chk->execute();
    $cres = $chk->get_result();
    if ($cres && $cres->num_rows > 0) {
        $chk->close();
        res("❌ Username already exists.");
    }
    $chk->close();

    $hashed = password_hash($password, PASSWORD_DEFAULT);

    // parent is reseller
    $parent_id = $resellerId;

    if ($formType === 'virtual') {
        $stmt = $conn->prepare("INSERT INTO wa_user (user_username, user_password, user_role, user_name, user_company, user_email, user_city, user_parent_id, user_status, user_created_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("ssisssii", $username, $hashed, $user_role, $name, $company, $email, $city, $parent_id);
    } elseif ($formType === 'dp') {
        if ($uploadedImagePath === null) res("❌ DP image is required.");
        $stmt = $conn->prepare("INSERT INTO wa_user (user_username, user_password, user_role, user_name, user_company, user_email, user_city, dp_image, user_parent_id, user_status, user_created_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("ssisssssi", $username, $hashed, $user_role, $name, $company, $email, $city, $uploadedImagePath, $parent_id);
    } elseif ($formType === 'verified') {
        $stmt = $conn->prepare("INSERT INTO wa_user (user_username, user_password, user_role, user_name, user_company, user_email, user_city, verified_name, user_parent_id, user_status, user_created_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("ssisssssi", $username, $hashed, $user_role, $name, $company, $email, $city, $verified_name, $parent_id);
    } else {
        res("❌ Invalid form type.");
    }

    if ($stmt->execute()) {
        $stmt->close();
        res("✅ User added successfully.");
    } else {
        $err = $stmt->error;
        $stmt->close();
        res("❌ Insert failed: " . $err);
    }
}

// close
$conn->close();
