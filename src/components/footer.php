<footer class="site-footer">
    <p>PHP Blog - share your ideas.</p>
    <?php if (!isset($_SESSION['user_id'])): ?>
        <a href="' . ($publicPathPrefix ?? '') . 'routes/registerPage.php">Join the blog</a>
    <?php endif; ?>
</footer>