    <?php

    function sanitize($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }

    if (!function_exists('redirect')) {
        function redirect($url) {
            header("Location: $url");
            exit();
        }
    }