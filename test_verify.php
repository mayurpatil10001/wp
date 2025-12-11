<?php
// 1) Plain password you try to login with:
$plain = 'simongobackwedontneeduh1925';

// 2) Copy-paste the hash from DB here exactly:
$hashFromDB = '$2y$10$0RxgVixrNzdiA9q0iUVa6uFBCwxS3uWD5ax2wFGCEW8ecUh1VpMRi';

// 3) Verify
if (password_verify($plain, $hashFromDB)) {
    echo "✅ password_verify OK — hash matches the plain password\n";
} else {
    echo "❌ password_verify FAILED — hash does NOT match\n";
}
