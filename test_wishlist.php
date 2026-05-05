<?php
// test_wishlist.php - Test if wishlist endpoint works
session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Wishlist</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <h2>Wishlist Test</h2>
    <button id="testBtn" data-id="1">Test Wishlist (Product ID: 1)</button>
    <div id="result"></div>
    
    <script>
    $(document).ready(function() {
        $('#testBtn').click(function() {
            let productId = $(this).data('id');
            $('#result').html('Loading...');
            
            $.ajax({
                url: 'add_to_wishlist.php',
                method: 'POST',
                data: { product_id: productId },
                dataType: 'json',
                success: function(response) {
                    $('#result').html('<pre>' + JSON.stringify(response, null, 2) + '</pre>');
                },
                error: function(xhr) {
                    $('#result').html('Error: ' + xhr.status + '<br>Response: ' + xhr.responseText);
                }
            });
        });
    });
    </script>
</body>
</html>