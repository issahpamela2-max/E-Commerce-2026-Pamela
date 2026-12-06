<?php
/*
 * The store name as set in the logo: the first word large, the rest in spaced
 * capitals beneath it (MANUEL / FURNITURE WORKS). Used by layout/header.php
 * and layout/footer.php next to layout/brand_mark.php.
 */
$brandWords = explode(' ', HM_SITE_NAME, 2);
?>
<span class="lx-brand-name">
    <strong><?php echo e($brandWords[0]); ?></strong>
    <?php if (isset($brandWords[1])): ?>
        <span class="lx-brand-sub"><?php echo e($brandWords[1]); ?></span>
    <?php endif; ?>
</span>
