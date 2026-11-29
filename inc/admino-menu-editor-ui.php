<?php
defined( 'ABSPATH' ) || exit;
$items       = admino_menu_editor_available_items();
$data        = admino_menu_editor_data();
$folders     = isset( $data['folders'] ) && is_array( $data['folders'] ) ? $data['folders'] : array();
$saved_items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
$top_items   = array_filter( $items, function( $item ) { return 'top' === $item['type']; } );
$sub_items   = array_filter( $items, function( $item ) { return 'sub' === $item['type']; } );
$top_titles  = array();
foreach ( $top_items as $top_item ) {
    $top_titles[ $top_item['slug'] ] = $top_item['title'];
}

function admino_menu_editor_image_field( $value, $class = 'admino-me-icon-url', $default_icon = 'dashicons-menu' ) {
    $value = is_string( $value ) ? $value : '';
    echo '<div class="admino-me-image-control">';
    printf( '<input type="hidden" class="%s" value="%s">', esc_attr( $class ), esc_attr( $value ) );
    printf( '<span class="admino-me-image-preview%s">%s</span>', $value ? ' has-image' : '', $value ? '<img src="' . esc_url( $value ) . '" alt="">' : '<span class="dashicons ' . esc_attr( $default_icon ) . '"></span>' );
    echo '<button type="button" class="button admino-me-upload-icon">انتخاب آیکون</button><button type="button" class="button admino-me-remove-icon">حذف آیکون</button></div>';
}
?>
<div class="admino-menu-editor" id="admino-menu-editor">
    <div class="admino-me-header">
        <div class="admino-me-header-copy"><h2>ویرایشگر منوی پیشخوان</h2><p>برای جابه‌جایی، دستگیره کنار هر آیتم را بکشید؛ با صفحه‌کلید نیز می‌توانید روی دستگیره رفته و از Alt + جهت بالا یا پایین استفاده کنید. تغییرات پس از فشردن دکمه ذخیره اعمال می‌شوند.</p></div>
        <div class="admino-me-header-controls">
            <label class="admino-me-enable" for="admino-me-enabled"><input type="checkbox" id="admino-me-enabled" <?php checked( admino_menu_editor_enabled() ); ?>> <span>فعال‌سازی ویرایشگر منو</span></label>
            <div class="admino-me-toolbar">
                <div class="admino-me-toolbar-actions">
                    <button type="button" class="button button-primary" id="admino-me-save" disabled><span class="dashicons dashicons-yes" aria-hidden="true"></span>ذخیره تنظیمات منو</button>
                    <button type="button" class="button admino-me-reset-button" id="admino-me-reset"><span class="dashicons dashicons-undo" aria-hidden="true"></span>بازنشانی به حالت اولیه</button>
                </div>
                <span id="admino-me-status" class="admino-me-status" role="status" aria-live="polite"></span>
            </div>
        </div>
    </div>

    <section class="admino-me-section">
        <div class="admino-me-section-title"><div><h3>پوشه‌های منو</h3><p class="description">ابتدا پوشه‌ها را بسازید؛ سپس از داخل کارت هر منو، مقصد آن را انتخاب کنید.</p></div><button type="button" class="button" id="admino-me-add-folder"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>افزودن پوشه</button></div>
        <div class="admino-me-folder-list" id="admino-me-folders">
        <?php foreach ( $folders as $folder_id => $folder ) : $folder_icon = isset( $folder['icon'] ) ? $folder['icon'] : ''; ?>
            <div class="admino-me-folder" data-folder-id="<?php echo esc_attr( $folder_id ); ?>">
                <button type="button" class="admino-me-drag" draggable="true" title="برای جابه‌جایی بکشید" aria-label="جابه‌جایی پوشه">☷</button><div class="admino-me-folder-main"><input class="admino-me-folder-title" type="text" value="<?php echo esc_attr( isset( $folder['title'] ) ? $folder['title'] : '' ); ?>" placeholder="عنوان پوشه"><small>نام پوشه</small></div>
                <?php admino_menu_editor_image_field( $folder_icon, 'admino-me-folder-icon-url', 'dashicons-folder' ); ?><button type="button" class="button admino-me-delete-folder">حذف پوشه</button>
            </div>
        <?php endforeach; ?>
        </div>
    </section>

    <section class="admino-me-section">
        <div class="admino-me-section-title"><div><h3>ساختار منوهای اصلی</h3><p class="description">ترتیب کارت‌ها ترتیب منوی پیشخوان است. آیکون سفارشی اختیاری است و در صورت حذف، آیکون پیش‌فرض وردپرس حفظ می‌شود.</p></div></div>
        <div class="admino-me-list" id="admino-me-top-list">
        <?php foreach ( $top_items as $item ) : $saved = isset( $saved_items[ $item['key'] ] ) && is_array( $saved_items[ $item['key'] ] ) ? $saved_items[ $item['key'] ] : array(); $title = isset( $saved['title'] ) && $saved['title'] !== $item['title'] ? $saved['title'] : ''; ?>
            <div class="admino-me-item" data-key="<?php echo esc_attr( $item['key'] ); ?>" data-default-title="<?php echo esc_attr( $item['title'] ); ?>">
                <button type="button" class="admino-me-drag" draggable="true" title="برای جابه‌جایی بکشید" aria-label="جابه‌جایی منو">☷</button><div class="admino-me-item-name"><strong><?php echo esc_html( $item['title'] ); ?></strong><code><?php echo esc_html( $item['slug'] ); ?></code></div>
                <div class="admino-me-field"><label>نام نمایشی</label><input class="admino-me-title" type="text" value="<?php echo esc_attr( $title ); ?>" placeholder="همان نام پیش‌فرض"></div>
                <div class="admino-me-field admino-me-destination"><label>قرارگیری</label><select class="admino-me-folder"><option value="">منوی اصلی</option><?php foreach ( $folders as $folder_id => $folder ) printf( '<option value="%s" %s>%s</option>', esc_attr( $folder_id ), selected( isset( $saved['folder'] ) ? $saved['folder'] : '', $folder_id, false ), esc_html( isset( $folder['title'] ) ? $folder['title'] : 'پوشه' ) ); ?></select></div>
                <div class="admino-me-field admino-me-icon-field"><label>آیکون سفارشی</label><?php admino_menu_editor_image_field( isset( $saved['icon'] ) ? $saved['icon'] : '' ); ?></div>
            </div>
        <?php endforeach; ?>
        </div>
    </section>

    <section class="admino-me-section">
        <div class="admino-me-section-title"><div><h3>زیرمنوها</h3><p class="description">زیرمنوها بر اساس منوی والد دسته‌بندی شده‌اند. هر گروه را جداگانه مرتب کنید یا به یکی از پوشه‌ها منتقل کنید.</p></div></div>
        <?php $grouped = array(); foreach ( $sub_items as $item ) $grouped[ $item['parent'] ][] = $item; foreach ( $grouped as $parent => $children ) : ?>
            <div class="admino-me-subgroup"><div class="admino-me-subgroup-heading"><span class="dashicons dashicons-arrow-left-alt2"></span><div><h4><?php echo esc_html( isset( $top_titles[ $parent ] ) ? $top_titles[ $parent ] : $parent ); ?></h4><code><?php echo esc_html( $parent ); ?></code></div><span class="admino-me-count"><?php echo esc_html( count( $children ) ); ?> آیتم</span></div>
                <div class="admino-me-list admino-me-sub-list" data-parent="<?php echo esc_attr( $parent ); ?>">
                <?php foreach ( $children as $item ) : $saved = isset( $saved_items[ $item['key'] ] ) && is_array( $saved_items[ $item['key'] ] ) ? $saved_items[ $item['key'] ] : array(); $title = isset( $saved['title'] ) && $saved['title'] !== $item['title'] ? $saved['title'] : ''; ?>
                    <div class="admino-me-item" data-key="<?php echo esc_attr( $item['key'] ); ?>" data-default-title="<?php echo esc_attr( $item['title'] ); ?>"><button type="button" class="admino-me-drag" draggable="true" title="برای جابه‌جایی بکشید" aria-label="جابه‌جایی زیرمنو">☷</button><div class="admino-me-item-name"><strong><?php echo esc_html( $item['title'] ); ?></strong><code><?php echo esc_html( $item['slug'] ); ?></code></div><div class="admino-me-field"><label>نام نمایشی</label><input class="admino-me-title" type="text" value="<?php echo esc_attr( $title ); ?>" placeholder="همان نام پیش‌فرض"></div><div class="admino-me-field admino-me-destination"><label>قرارگیری</label><select class="admino-me-folder"><option value="">زیرمنوی اصلی</option><?php foreach ( $folders as $folder_id => $folder ) printf( '<option value="%s" %s>%s</option>', esc_attr( $folder_id ), selected( isset( $saved['folder'] ) ? $saved['folder'] : '', $folder_id, false ), esc_html( isset( $folder['title'] ) ? $folder['title'] : 'پوشه' ) ); ?></select></div></div>
                <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
</div>
