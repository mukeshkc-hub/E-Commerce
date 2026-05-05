$(document).ready(function() {
    // Phone validation for all forms
    $('form').on('submit', function(e) {
        var phoneField = $(this).find('input[name="phone"]');
        if(phoneField.length && phoneField.val()) {
            var phone = phoneField.val();
            var nepalRegex = /^98[0-9]{8}$|^97[0-9]{8}$|^96[0-9]{8}$/;
            if(!nepalRegex.test(phone)) {
                alert('Please enter a valid Nepal mobile number (98XXXXXXXX, 97XXXXXXXX, or 96XXXXXXXX)');
                e.preventDefault();
                return false;
            }
        }
        
        // Password validation for registration/changepassword
        var passField = $(this).find('input[name="password"], input[name="new_password"]');
        if(passField.length && passField.val()) {
            var password = passField.val();
            if(password.length < 8 || !/[A-Z]/.test(password) || !/[0-9]/.test(password)) {
                alert('Password must be at least 8 characters and contain at least 1 uppercase letter and 1 number!');
                e.preventDefault();
                return false;
            }
        }
        
        // Confirm password
        var confirmField = $(this).find('input[name="confirm_password"]');
        if(confirmField.length) {
            var passwordField = $(this).find('input[name="password"], input[name="new_password"]');
            if(passwordField.val() !== confirmField.val()) {
                alert('Passwords do not match!');
                e.preventDefault();
                return false;
            }
        }
    });
    
    // Smooth scroll for anchor links
    $('a[href^="#"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this.hash);
        if(target.length) {
            $('html, body').animate({ scrollTop: target.offset().top - 70 }, 800);
        }
    });
    
    // Navbar active state
    var currentPage = window.location.pathname.split('/').pop();
    $('.navbar-nav .nav-link').each(function() {
        var href = $(this).attr('href');
        if(href === currentPage) {
            $(this).addClass('active');
        }
    });
    
    // Image preview for file uploads
    $('input[type="file"]').on('change', function(e) {
        if(this.files && this.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $(this).closest('form').find('.image-preview').remove();
                $(this).closest('.mb-3').append('<img src="'+e.target.result+'" class="image-preview mt-2" width="150">');
            }.bind(this);
            reader.readAsDataURL(this.files[0]);
        }
    });
});
// --- Sticky Navbar Scroll Logic - START ---
// This function runs independently and does not interfere with other JS features

$(document).ready(function() {
    // Check scroll position on page load
    checkScroll();

    // Listen for scroll events
    $(window).on('scroll', function() {
        checkScroll();
    });

    function checkScroll() {
        // If we've scrolled more than 50 pixels from the top
        if ($(window).scrollTop() > 50) {
            $('.navbar').addClass('navbar-scrolled');
        } else {
            $('.navbar').removeClass('navbar-scrolled');
        }
    }
});

// --- Smooth Scrolling for Anchor Links (Optional but good) ---
// This makes internal links like "#courses" scroll smoothly without page reload
$(document).on('click', 'a[href^="#"]', function(event) {
    var target = $(this.getAttribute('href'));
    if (target.length) {
        event.preventDefault();
        $('html, body').stop().animate({
            scrollTop: target.offset().top - 70 // Offset for sticky header height
        }, 600);
    }
});
// --- Sticky Navbar Scroll Logic - END ---

// ============================================
// STICKY NAVBAR SCROLL EFFECT
// ============================================
$(document).ready(function() {
    // Check scroll position on page load
    checkScroll();

    // Listen for scroll events
    $(window).on('scroll', function() {
        checkScroll();
    });

    function checkScroll() {
        // If we've scrolled more than 100 pixels from the top
        if ($(window).scrollTop() > 100) {
            $('.main-navbar').addClass('navbar-scrolled');
        } else {
            $('.main-navbar').removeClass('navbar-scrolled');
        }
    }
});

// ============================================
// SMOOTH SCROLLING FOR ANCHOR LINKS
// ============================================
$(document).on('click', 'a[href^="#"]', function(event) {
    var target = $(this.getAttribute('href'));
    if (target.length) {
        event.preventDefault();
        $('html, body').stop().animate({
            scrollTop: target.offset().top - 80
        }, 600);
    }
});

// ============================================
// ACTIVE NAVIGATION LINK HIGHLIGHTING
// ============================================
$(document).ready(function() {
    var currentUrl = window.location.pathname.split('/').pop();
    if (currentUrl === '' || currentUrl === 'index.php') {
        currentUrl = 'index.php';
    }
    
    $('.main-navbar .navbar-nav .nav-link').each(function() {
        var href = $(this).attr('href');
        if (href === currentUrl) {
            $(this).addClass('active');
        }
    });
});