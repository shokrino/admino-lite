<?php
/**
 * Settings page shell.
 *
 * @var array  $tabs
 * @var string $tab
 * @var array  $fields
 * @var array  $values
 * @var array  $summary
 * @var string $notice
 * @var array  $counts
 */
defined( 'ABSPATH' ) || exit;

$admnl_notices = array(
    'saved'    => array( 'تنظیمات ذخیره شد.', 'ok' ),
    'error'    => array( 'ذخیره انجام نشد. مقدارها را بررسی کنید.', 'error' ),
    'imported' => array( number_format_i18n( $counts['applied'] ) . ' تنظیم از فایل پشتیبان بازگردانی شد.' . ( $counts['skipped'] ? ' ' . number_format_i18n( $counts['skipped'] ) . ' مقدار نامعتبر بود و تغییر نکرد.' : '' ), $counts['skipped'] ? 'warn' : 'ok' ),
    'reset'    => array( 'تنظیمات ادمینو به حالت پیش‌فرض برگشت.', 'ok' ),
);
$admnl_card_head = static function ( $card ) {
    echo '<div class="admnl-card__head"><div><h2>' . esc_html( $card['title'] ) . '</h2>';
    if ( ! empty( $card['text'] ) ) {
        echo '<p>' . esc_html( $card['text'] ) . '</p>';
    }
    echo '</div><span class="admnl-card__icon">' . ADMNL_Settings::icon( $card['icon'] ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
};
?>
<h1>تنظیمات ادمینو</h1>
<hr class="wp-header-end">
<div class="wrap admnl-settings" id="admnl-settings" dir="rtl" lang="fa" data-initial-tab="<?php echo esc_attr( $tab ); ?>">

    <header class="admnl-head">
        <div class="admnl-brand">
            <img class="admnl-brand__logo" src="<?php echo esc_url( ADMNL_ASSETS . '/img/admino-type.png' ); ?>" alt="ادمینو" width="300" height="88">
            <p>زیباسازی و مدیریت حرفه‌ای پیشخوان وردپرس | از تیم شکرینو</p>
        </div>
        <div class="admnl-head__actions">
            <span class="admnl-head__version">نسخه <bdi><?php echo esc_html( ADMNL_VERSION ); ?></bdi></span>
        </div>
    </header>

    <?php if ( isset( $admnl_notices[ $notice ] ) ) : ?>
        <p class="admnl-notice" data-tone="<?php echo esc_attr( $admnl_notices[ $notice ][1] ); ?>" role="status"><?php echo esc_html( $admnl_notices[ $notice ][0] ); ?></p>
    <?php endif; ?>

    <form class="admnl-layout" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-admnl-form novalidate>
        <input type="hidden" name="action" value="<?php echo esc_attr( ADMNL_Settings::SAVE ); ?>">
        <input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
        <?php wp_nonce_field( ADMNL_Settings::SAVE, '_wpnonce', false ); ?>

        <nav class="admnl-tabs" aria-label="بخش‌های تنظیمات">
            <p>بخش‌های تنظیمات</p>
            <?php foreach ( $tabs as $admnl_slug => $admnl_tab ) : ?>
                <a href="<?php echo esc_url( ADMNL_Settings::page_url( $admnl_slug ) ); ?>" data-tab="<?php echo esc_attr( $admnl_slug ); ?>"<?php echo $admnl_slug === $tab ? ' aria-current="page"' : ''; ?>><?php echo ADMNL_Settings::icon( $admnl_tab['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $admnl_tab['title'] ); ?></span></a>
            <?php endforeach; ?>
        </nav>

        <div class="admnl-main">
            <?php foreach ( $tabs as $admnl_slug => $admnl_tab ) : ?>
                <section class="admnl-section" data-section="<?php echo esc_attr( $admnl_slug ); ?>"<?php echo isset( $admnl_tab['panel'] ) ? ' data-wide' : ''; ?> aria-label="<?php echo esc_attr( $admnl_tab['title'] ); ?>"<?php echo $admnl_slug === $tab ? '' : ' hidden'; ?>>
                    <?php if ( isset( $admnl_tab['panel'] ) ) : ?>
                        <div class="admnl-panel" data-admnl-panel="<?php echo esc_attr( $admnl_slug ); ?>">
                            <?php include $admnl_tab['panel']; ?>
                        </div>
                    <?php else : ?>
                        <?php foreach ( $admnl_tab['cards'] as $admnl_card ) : ?>
                            <div class="admnl-card"<?php echo empty( $admnl_card['id'] ) ? '' : ' data-card="' . esc_attr( $admnl_card['id'] ) . '"'; ?><?php echo empty( $admnl_card['if'] ) ? '' : ' data-if="' . esc_attr( implode( ' ', $admnl_card['if'] ) ) . '"'; ?>>
                                <?php $admnl_card_head( $admnl_card ); ?>
                                <div class="admnl-card__body">
                                    <?php
                                    foreach ( $admnl_card['fields'] as $admnl_key ) {
                                        include __DIR__ . '/field.php';
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if ( 'tools' === $admnl_slug ) : ?>
                            <?php include __DIR__ . '/tools.php'; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>

        <aside class="admnl-side">
            <div class="admnl-card admnl-summary">
                <div class="admnl-summary__head">
                    <span><?php echo ADMNL_Settings::icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <div><small>نمای کلی</small><strong>وضعیت ادمینو</strong></div>
                </div>
                <ul class="admnl-summary__list">
                    <?php foreach ( $summary as $admnl_id => $admnl_item ) : ?>
                        <li data-summary="<?php echo esc_attr( $admnl_id ); ?>" data-on="<?php echo $admnl_item[2] ? 'true' : 'false'; ?>">
                            <a href="<?php echo esc_url( ADMNL_Settings::page_url( $admnl_item[3] ) ); ?>" data-tab-link="<?php echo esc_attr( $admnl_item[3] ); ?>"><?php echo esc_html( $admnl_item[0] ); ?></a>
                            <span data-summary-value><?php echo esc_html( $admnl_item[1] ); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="admnl-save">
                <button type="submit" class="admnl-button admnl-button--primary" data-save><?php echo ADMNL_Settings::icon( 'save' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>ذخیره تغییرات</button>
                <span role="status" aria-live="polite" data-feedback></span>
            </div>
            <div class="admnl-card admnl-support">
                <p><?php echo ADMNL_Settings::icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>پیشنهادی برای نسخه بعدی ادمینو دارید؟</p>
                <a href="https://www.instagram.com/shokrino.wp/" target="_blank" rel="noopener noreferrer">اینستاگرام شکرینو</a>
                <a href="https://shokrino.com/" target="_blank" rel="noopener noreferrer">آموزش رایگان وردپرس در شکرینو</a>
            </div>
        </aside>
    </form>
</div>
