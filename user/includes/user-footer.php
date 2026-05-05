<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>

<script>
$(document).ready(function() {
    // Add active class to current nav item
    var currentUrl = window.location.pathname;
    $('.sidebar .nav-link').each(function() {
        if(currentUrl.indexOf($(this).attr('href')) !== -1) {
            $(this).addClass('active');
        }
    });
});
</script>

</body>
</html>