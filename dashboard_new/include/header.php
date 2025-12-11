<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!-- Header Start -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <a class="navbar-brand" href="dashboard.php">Bulk WhatsApp</a>
  <span class="ml-auto text-light">
    <marquee behavior="scroll" direction="left">
      Dear Customers - WhatsApp Campaign Time Are From Monday to Saturday 10:00 AM to 7:00 PM
    </marquee>
  </span>
  <ul class="navbar-nav ml-auto">
    <li class="nav-item dropdown">
      <a class="nav-link dropdown-toggle text-light" href="#" id="userMenu" data-toggle="dropdown">
        <i class="fas fa-user-circle"></i> Admin
      </a>
      <div class="dropdown-menu dropdown-menu-right">
        <a class="dropdown-item" href="profile.php"><i class="fas fa-user"></i> Profile</a>
        <a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </li>
  </ul>
</nav>
<!-- Header End -->