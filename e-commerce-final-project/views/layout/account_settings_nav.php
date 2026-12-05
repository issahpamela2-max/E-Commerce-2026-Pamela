<?php
/*
 * Start of the Account settings pages (edit_account.php, change_pass.php and
 * delete_account.php): the account menu, then the page heading. The page sets
 * $settingsPage to 'details', 'password' or 'close' and closes the two <div>s
 * opened at the end of this file.
 */
$accountPage = $settingsPage;
require __DIR__ . '/account_menu.php';
?>
<div class="ac-content">
    <div class="hm-account-head">
        <div>
            <h1>Account settings</h1>
        </div>
    </div>
    <div>
