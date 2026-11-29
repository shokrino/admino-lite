<?php
/**
 * One settings row.
 *
 * @var string $admnl_key
 * @var array  $fields
 * @var array  $values
 */
defined( 'ABSPATH' ) || exit;

$admnl_field   = $fields[ $admnl_key ];
$admnl_type    = $admnl_field['type'];
$admnl_id      = 'admnl-field-' . $admnl_key;
$admnl_name    = 'settings[' . $admnl_key . ']';
$admnl_value   = $values[ $admnl_key ];
$admnl_hint    = isset( $admnl_field['hint'] ) ? $admnl_field['hint'] : '';
$admnl_if      = empty( $admnl_field['if'] ) ? '' : implode( ' ', $admnl_field['if'] );
$admnl_desc    = $admnl_hint ? ' aria-describedby="' . esc_attr( $admnl_id . '-hint' ) . '"' : '';
$admnl_group   = in_array( $admnl_type, array( 'segment', 'image' ), true );
$admnl_options = isset( $admnl_field['options'] ) ? $admnl_field['options'] : array();
// Keep a stored value that is no longer listed (e.g. a deleted role) selectable.
if ( $admnl_options && '' !== $admnl_value && ! isset( $admnl_options[ $admnl_value ] ) ) {
    $admnl_options[ $admnl_value ] = 'مقدار فعلی: ' . $admnl_value;
}
$admnl_class = 'admnl-field admnl-field--' . $admnl_type;
?>
<div class="<?php echo esc_attr( $admnl_class ); ?>" data-field="<?php echo esc_attr( $admnl_key ); ?>"<?php echo $admnl_if ? ' data-if="' . esc_attr( $admnl_if ) . '"' : ''; ?>>
    <div class="admnl-field__label">
        <?php if ( $admnl_group ) : ?>
            <span id="<?php echo esc_attr( $admnl_id . '-label' ); ?>"><?php echo esc_html( $admnl_field['label'] ); ?></span>
        <?php else : ?>
            <label for="<?php echo esc_attr( $admnl_id ); ?>"><?php echo esc_html( $admnl_field['label'] ); ?></label>
        <?php endif; ?>
        <?php if ( $admnl_hint ) : ?>
            <p id="<?php echo esc_attr( $admnl_id . '-hint' ); ?>"><?php echo esc_html( $admnl_hint ); ?></p>
        <?php endif; ?>
    </div>
    <div class="admnl-field__control">
        <?php if ( 'switch' === $admnl_type ) : ?>
            <span class="admnl-switch">
                <input type="hidden" name="<?php echo esc_attr( $admnl_name ); ?>" value="0">
                <input type="checkbox" id="<?php echo esc_attr( $admnl_id ); ?>" name="<?php echo esc_attr( $admnl_name ); ?>" value="1"<?php checked( $admnl_value ); ?><?php echo $admnl_desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                <span aria-hidden="true"></span>
            </span>
        <?php elseif ( 'segment' === $admnl_type ) : ?>
            <div class="admnl-segment" role="radiogroup" aria-labelledby="<?php echo esc_attr( $admnl_id . '-label' ); ?>"<?php echo $admnl_desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                <?php foreach ( $admnl_options as $admnl_option => $admnl_text ) : ?>
                    <label><input type="radio" name="<?php echo esc_attr( $admnl_name ); ?>" value="<?php echo esc_attr( $admnl_option ); ?>"<?php checked( $admnl_value, (string) $admnl_option ); ?>><span><?php echo esc_html( $admnl_text ); ?></span></label>
                <?php endforeach; ?>
            </div>
        <?php elseif ( 'select' === $admnl_type ) : ?>
            <select id="<?php echo esc_attr( $admnl_id ); ?>" name="<?php echo esc_attr( $admnl_name ); ?>"<?php echo $admnl_desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                <?php foreach ( $admnl_options as $admnl_option => $admnl_text ) : ?>
                    <option value="<?php echo esc_attr( $admnl_option ); ?>"<?php selected( $admnl_value, (string) $admnl_option ); ?>><?php echo esc_html( $admnl_text ); ?></option>
                <?php endforeach; ?>
            </select>
        <?php elseif ( 'color' === $admnl_type ) : ?>
            <?php $admnl_swatch = preg_match( '/\A#([0-9a-f])([0-9a-f])([0-9a-f])\z/i', $admnl_value, $admnl_m ) ? '#' . $admnl_m[1] . $admnl_m[1] . $admnl_m[2] . $admnl_m[2] . $admnl_m[3] . $admnl_m[3] : substr( $admnl_value, 0, 7 ); ?>
            <span class="admnl-color" data-color>
                <input type="color" value="<?php echo esc_attr( preg_match( '/\A#[0-9a-f]{6}\z/i', $admnl_swatch ) ? strtolower( $admnl_swatch ) : '#000000' ); ?>" aria-label="<?php echo esc_attr( 'انتخاب ' . $admnl_field['label'] ); ?>" data-color-swatch>
                <input type="text" id="<?php echo esc_attr( $admnl_id ); ?>" name="<?php echo esc_attr( $admnl_name ); ?>" value="<?php echo esc_attr( $admnl_value ); ?>" dir="ltr" maxlength="9" spellcheck="false" autocomplete="off" data-color-text<?php echo $admnl_desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
            </span>
        <?php elseif ( 'image' === $admnl_type ) : ?>
            <div class="admnl-media" data-media data-title="<?php echo esc_attr( $admnl_field['label'] ); ?>">
                <span class="admnl-media__preview" data-media-preview><?php echo $admnl_value ? '<img src="' . esc_url( $admnl_value ) . '" alt="">' : ADMNL_Settings::icon( 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <span class="admnl-media__body">
                    <input type="text" id="<?php echo esc_attr( $admnl_id ); ?>" name="<?php echo esc_attr( $admnl_name ); ?>" value="<?php echo esc_attr( $admnl_value ); ?>" dir="ltr" spellcheck="false" autocomplete="off" placeholder="https://" aria-labelledby="<?php echo esc_attr( $admnl_id . '-label' ); ?>" data-media-input<?php echo $admnl_desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                    <span class="admnl-media__actions">
                        <button type="button" class="admnl-button admnl-button--quiet" data-media-pick><?php echo $admnl_value ? 'تغییر تصویر' : 'انتخاب تصویر'; ?></button>
                        <button type="button" class="admnl-media__clear" data-media-clear aria-label="حذف تصویر"<?php echo $admnl_value ? '' : ' hidden'; ?>><?php echo ADMNL_Settings::icon( 'trash' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
                    </span>
                </span>
                <template data-media-empty><?php echo ADMNL_Settings::icon( 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></template>
            </div>
        <?php elseif ( 'textarea' === $admnl_type ) : ?>
            <textarea id="<?php echo esc_attr( $admnl_id ); ?>" name="<?php echo esc_attr( $admnl_name ); ?>" rows="4"<?php echo $admnl_desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_textarea( $admnl_value ); ?></textarea>
        <?php elseif ( 'code' === $admnl_type ) : ?>
            <div class="admnl-code">
                <textarea id="<?php echo esc_attr( $admnl_id ); ?>" name="<?php echo esc_attr( $admnl_name ); ?>" rows="20" dir="ltr" spellcheck="false" autocomplete="off" data-code><?php echo esc_textarea( $admnl_value ); ?></textarea>
            </div>
        <?php else : ?>
            <input type="text" id="<?php echo esc_attr( $admnl_id ); ?>" name="<?php echo esc_attr( $admnl_name ); ?>" value="<?php echo esc_attr( $admnl_value ); ?>"<?php echo 'url' === $admnl_type ? ' dir="ltr" spellcheck="false" autocomplete="off" inputmode="url" placeholder="https://"' : ''; ?><?php echo $admnl_desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
        <?php endif; ?>
        <p class="admnl-field__error" data-field-error hidden></p>
    </div>
</div>
