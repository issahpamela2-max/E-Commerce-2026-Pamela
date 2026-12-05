<?php
/*
 * Sign out is a small form (POST with the form token), styled like a link.
 * Included from header.php, footer.php, admin_header.php and my_account.php.
 * The including page can set $signoutClass first.
 */
$signoutClass = $signoutClass ?? 'hm-text-link';
?>
<form class="hm-signout-form" action="<?php echo BASE_URL; ?>logout.php" method="POST">
    <?php echo hm_csrf_field(); ?>
    <button type="submit" class="<?php echo e($signoutClass); ?>">Sign out</button>
</form>
