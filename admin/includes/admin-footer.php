        </main>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Set active class based on current URL
$(document).ready(function() {
    var currentUrl = window.location.pathname;
    $('.sidebar .nav-link').each(function() {
        var href = $(this).attr('href');
        if(currentUrl.indexOf(href) !== -1 && href !== '#') {
            $(this).addClass('active');
        }
    });
});
</script>

</body>
</html>