<?php

$footerHTML = '<footer class="site-footer">
        <p>PHP Blog - share your ideas.</p>';

if (!isset($_SESSION['user_id'])) {
    $footerHTML .= '<a href="' . ($publicPathPrefix ?? '') . 'routes/registerPage.php">Join the blog</a>';
}

$footerHTML .= '</footer>';
