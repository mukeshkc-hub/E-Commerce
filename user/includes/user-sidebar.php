<nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar" style="background-color: #0A1D4D !important; min-height: 100vh;">
    <div class="position-sticky pt-3">
        <div class="text-center mb-4">
            <img src="../assets/images/logo.png" alt="SITHM" style="max-width: 120px;">
            <h5 class="text-white mt-2">Student Panel</h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php" style="color: #FFFFFF !important;">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : '' ?>" href="profile.php" style="color: #FFFFFF !important;">
                    <i class="fas fa-user"></i> My Profile
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'applications.php' ? 'active' : '' ?>" href="applications.php" style="color: #FFFFFF !important;">
                    <i class="fas fa-clipboard-list"></i> My Applications
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'change-password.php' ? 'active' : '' ?>" href="change-password.php" style="color: #FFFFFF !important;">
                    <i class="fas fa-key"></i> Change Password
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-danger" href="../logout.php" style="color: #ff6b6b !important;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</nav>

<style>
    .sidebar .nav-link {
        transition: all 0.3s ease;
        padding: 12px 15px;
        margin: 5px 0;
        border-radius: 5px;
    }
    .sidebar .nav-link:hover {
        background-color: #C8A74E !important;
        color: #0A1D4D !important;
        transform: translateX(5px);
    }
    .sidebar .nav-link.active {
        background-color: #C8A74E !important;
        color: #0A1D4D !important;
        font-weight: bold;
    }
    .sidebar .nav-link i {
        margin-right: 10px;
        width: 20px;
    }
</style>