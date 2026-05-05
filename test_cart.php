<?php
// test_cart.php - Test if add_to_cart.php is working
session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Cart</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <h2>Test Add to Cart</h2>
    <button id="testBtn" data-id="1">Add Product ID 1 to Cart</button>
    <div id="result"></div>
    
    <script>
    $(document).ready(function() {
        $('#testBtn').click(function() {
            let productId = $(this).data('id');
            $('#result').html('Loading...');
            
            $.ajax({
                url: 'add_to_cart.php',
                method: 'POST',
                data: { product_id: productId, quantity: 1 },
                dataType: 'json',
                success: function(response) {
                    $('#result').html('<pre style="background:#d4edda;padding:10px;">SUCCESS: ' + JSON.stringify(response, null, 2) + '</pre>');
                },
                error: function(xhr) {
                    $('#result').html('<pre style="background:#f8d7da;padding:10px;">ERROR: ' + xhr.status + '<br>Response: ' + xhr.responseText + '</pre>');
                }
            });
        });
    });
    </script>
</body>
</html>