<nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item"><a class="nav-link text-white" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="courses.php"><i class="fas fa-book"></i> Courses</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="users.php"><i class="fas fa-users"></i> Students</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="admissions.php"><i class="fas fa-clipboard-list"></i> Admissions</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="hero-slider.php"><i class="fas fa-images"></i> Hero Slider</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="gallery.php"><i class="fas fa-images"></i> Gallery</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="blogs.php"><i class="fas fa-newspaper"></i> Blog/News</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="testimonials.php"><i class="fas fa-star"></i> Testimonials</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="contacts.php"><i class="fas fa-envelope"></i> Messages</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="change-password.php"><i class="fas fa-key"></i> Change Password</a></li>
            <li class="nav-item"><a class="nav-link" href="video-price-list.php"><i class="fas fa-money-bill-wave"></i> Video Price List</a></li>
            <li class="nav-item"><a class="nav-link" href="video-bookings.php"><i class="fas fa-calendar-check"></i> Video Bookings
                    <?php
                    $pending_count = $pdo->query("SELECT COUNT(*) FROM video_bookings WHERE status = 'pending'")->fetchColumn();
                    if($pending_count > 0) {
                        echo '<span class="badge bg-danger ms-2">' . $pending_count . '</span>';
                    }
                    ?>
                </a>
            </li>
            <li class="nav-item"><a class="nav-link text-white" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
</nav>