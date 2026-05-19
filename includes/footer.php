<?php
// Compatibility footer shim
if (function_exists('layout_foot')) {
    layout_foot();
} else {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off') ? 'https' : 'http';
    $base  = $proto.'://'.($_SERVER['HTTP_HOST']??'').rtrim(dirname($_SERVER['SCRIPT_NAME']??''), '/');
    echo "\n  </main>\n</div>\n</div>\n";
    echo '<script src="'.$base.'/js/app.js"></script>';
    echo "\n</body>\n</html>";
}
