<?php
/**
 * Backup, restore and reset.
 */
defined( 'ABSPATH' ) || exit;

$admnl_export_url = wp_nonce_url( admin_url( 'admin-post.php?action=' . ADMNL_Settings::EXPORT ), ADMNL_Settings::EXPORT );
?>
<div class="admnl-card" data-standalone data-transfer
    data-endpoint="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
    data-max="<?php echo esc_attr( ADMNL_Settings::MAX_IMPORT ); ?>"
    data-import-action="<?php echo esc_attr( ADMNL_Settings::IMPORT ); ?>"
    data-import-nonce="<?php echo esc_attr( wp_create_nonce( ADMNL_Settings::IMPORT ) ); ?>"
    data-reset-action="<?php echo esc_attr( ADMNL_Settings::RESET ); ?>"
    data-reset-nonce="<?php echo esc_attr( wp_create_nonce( ADMNL_Settings::RESET ) ); ?>">
    <div class="admnl-card__head">
        <div><h2>پشتیبان و انتقال تنظیمات</h2><p>همه تنظیمات این صفحه و ساختار ویرایشگر منو در یک فایل؛ برای انتقال به سایت دیگر یا نگه‌داری نسخه پشتیبان. نقش‌ها و دسترسی‌ها در فایل نیستند.</p></div>
        <span class="admnl-card__icon"><?php echo ADMNL_Settings::icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
    </div>
    <div class="admnl-card__body">
        <p class="admnl-transfer__feedback" data-transfer-feedback role="alert" hidden></p>
        <div class="admnl-field">
            <div class="admnl-field__label"><span>دریافت فایل پشتیبان</span><p>یک فایل JSON چند کیلوبایتی.</p></div>
            <div class="admnl-field__control">
                <a class="admnl-button admnl-button--quiet" href="<?php echo esc_url( $admnl_export_url ); ?>"><?php echo ADMNL_Settings::icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>دریافت فایل</a>
            </div>
        </div>
        <div class="admnl-field">
            <div class="admnl-field__label"><label for="admnl-import-file">بازگردانی از فایل</label><p>مقدارهای فعلی با مقدارهای فایل جایگزین می‌شوند؛ مقدار نامعتبر نادیده گرفته می‌شود.</p></div>
            <div class="admnl-field__control">
                <span class="admnl-transfer__import">
                    <input type="file" id="admnl-import-file" accept="application/json,.json" data-import-file>
                    <button type="button" class="admnl-button admnl-button--quiet" data-import disabled><?php echo ADMNL_Settings::icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>بازگردانی</button>
                </span>
            </div>
        </div>
    </div>
</div>
<div class="admnl-card" data-standalone>
    <div class="admnl-card__head">
        <div><h2>بازنشانی</h2><p>تنظیمات این صفحه به حالت اولیه نصب افزونه برمی‌گردد. ویرایشگر منو و نقش‌ها دست نمی‌خورند؛ هرکدام بازنشانی جداگانه دارند.</p></div>
        <span class="admnl-card__icon"><?php echo ADMNL_Settings::icon( 'reset' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
    </div>
    <div class="admnl-card__body">
        <div class="admnl-field">
            <div class="admnl-field__label"><span>بازگشت به تنظیمات پیش‌فرض</span><p>پیش از این کار، یک فایل پشتیبان بگیرید.</p></div>
            <div class="admnl-field__control">
                <button type="button" class="admnl-button admnl-button--danger" data-reset><?php echo ADMNL_Settings::icon( 'reset' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>بازنشانی تنظیمات</button>
            </div>
        </div>
    </div>
</div>
