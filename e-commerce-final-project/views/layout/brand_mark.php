<?php /* The logo: the one uploaded in Admin > Site content > Store details, or the house mark drawn in the
   current text colour. Used by layout/header.php, layout/footer.php and the admin frame. */ ?>
<?php if (hm_setting('store_logo') !== '' && hm_image_path_url(hm_setting('store_logo')) !== ''): ?>
<img class="lx-brand-mark lx-brand-logo" src="<?php echo e(hm_image_path_url(hm_setting('store_logo'))); ?>" alt="">
<?php else: ?>
<svg class="lx-brand-mark" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="M16 3.6 2.6 15.3l1.9 2.2 1.7-1.5v12.6h7.6v-7.4h4.4v7.4h7.6V16l1.7 1.5 1.9-2.2z"/></svg>
<?php endif; ?>
