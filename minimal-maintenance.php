<?php
/**
 * Plugin Name: Minimal Maintenance
 * Description: Muestra una página de mantenimiento con logotipo, textos configurables y fecha y hora de fin opcional.
 * Version: 1.1.1
 * Author: Elias Gómez
 * Author URI: https://eliasgomez.pro/
 * Text Domain: minimal-maintenance
 * Domain Path: /languages
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Añadir campos en Ajustes → Lectura
 */
add_action( 'admin_init', function () {

    add_settings_section(
        'eg_maintenance_section',
        'Modo mantenimiento',
        function() {
            echo '<p>Configura la página que verán los visitantes cuando la web esté en mantenimiento, que mostrará el logotipo antes de estos textos.</p>';
        },
        'reading'
    );

    // registrar opciones
    register_setting(
        'reading',
        'eg_maintenance_title',
        [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'Volvemos en breve 👋',
        ]
    );

    register_setting(
        'reading',
        'eg_maintenance_message',
        [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_textarea_field',
            'default'           => 'Estamos realizando mejoras en la web.',
        ]
    );

    register_setting(
        'reading',
        'eg_maintenance_bgcolor',
        [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_hex_color',
            'default'           => '#0f172a',
        ]
    );

    register_setting(
        'reading',
        'eg_maintenance_end',
        [
            'type'              => 'integer',
            'sanitize_callback' => function ( $value ) {
                if ( ! is_scalar( $value ) ) {
                    add_settings_error(
                        'eg_maintenance_end',
                        'invalid_datetime',
                        'La fecha y hora de fin no es válida. Se conserva el valor anterior.',
                        'error'
                    );
                    return (int) get_option( 'eg_maintenance_end', 0 );
                }

                $value = trim( (string) $value );
                if ( '' === $value ) {
                    return 0;
                }

                $end_datetime = DateTimeImmutable::createFromFormat( '!Y-m-d\\TH:i', $value, wp_timezone() );
                $date_errors  = DateTimeImmutable::getLastErrors();

                if (
                    ! $end_datetime
                    || ( $date_errors && ( $date_errors['warning_count'] > 0 || $date_errors['error_count'] > 0 ) )
                    || $end_datetime->format( 'Y-m-d\\TH:i' ) !== $value
                ) {
                    add_settings_error(
                        'eg_maintenance_end',
                        'invalid_datetime',
                        'La fecha y hora de fin no es válida. Se conserva el valor anterior.',
                        'error'
                    );
                    return (int) get_option( 'eg_maintenance_end', 0 );
                }

                return $end_datetime->getTimestamp();
            },
            'default'           => 0,
        ]
    );

    // campo de título
    add_settings_field(
        'eg_maintenance_title',
        'Título mantenimiento',
        function () {
            $value = get_option( 'eg_maintenance_title', 'Volvemos en breve 👋' );
            echo '<input type="text" id="eg_maintenance_title" name="eg_maintenance_title" value="' . esc_attr( $value ) . '" class="regular-text" />';
            echo '<p class="description">Encabezado que verá el visitante cuando la web esté en mantenimiento.</p>';
        },
        'reading',
        'eg_maintenance_section'
    );

    // campo de mensaje
    add_settings_field(
        'eg_maintenance_message',
        'Mensaje mantenimiento',
        function () {
            $value = get_option( 'eg_maintenance_message', 'Estamos realizando mejoras en la web.' );
            echo '<textarea name="eg_maintenance_message" rows="3" class="large-text">' . esc_textarea( $value ) . '</textarea>';
            echo '<p class="description">Texto debajo del título.</p>';
        },
        'reading',
        'eg_maintenance_section'
    );

    // campo color de fondo
    add_settings_field(
        'eg_maintenance_bgcolor',
        'Color de fondo',
        function () {
            $value = get_option( 'eg_maintenance_bgcolor', '#0f172a' );
            echo '<input type="color" name="eg_maintenance_bgcolor" value="' . esc_attr( $value ) . '" />';
            echo '<p class="description">Color de fondo de la página de mantenimiento.</p>';
        },
        'reading',
        'eg_maintenance_section'
    );

    add_settings_field(
        'eg_maintenance_end',
        'Fin del mantenimiento',
        function () {
            $end_timestamp = (int) get_option( 'eg_maintenance_end', 0 );
            $end_value     = $end_timestamp ? wp_date( 'Y-m-d\\TH:i', $end_timestamp, wp_timezone() ) : '';

            echo '<input type="datetime-local" name="eg_maintenance_end" value="' . esc_attr( $end_value ) . '" class="regular-text" />';
            echo '<p class="description">Opcional. Deja el campo vacío para mantener el modo indefinidamente. Se usa la zona horaria configurada en WordPress.</p>';

            if ( $end_timestamp && $end_timestamp <= current_datetime()->getTimestamp() ) {
                echo '<p class="description">La fecha ya ha pasado y el modo mantenimiento no se mostrará a los visitantes.</p>';
            }
        },
        'reading',
        'eg_maintenance_section'
    );
});

/**
 * Enlace "Settings" en la lista de plugins → lleva a Ajustes → Lectura
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
    $url      = admin_url( 'options-reading.php#eg_maintenance_title' );
    $settings = '<a href="' . esc_url( $url ) . '">Configuración</a>';
    array_unshift( $links, $settings );
    return $links;
} );

/**
 * Mostrar la página de mantenimiento al público
 */
add_action( 'template_redirect', function () {

    // si el usuario está logueado, no mostramos mantenimiento
    if ( is_user_logged_in() ) {
        return;
    }

    $request_uri = $_SERVER['REQUEST_URI'] ?? '';

    // permitir login y admin
    if ( substr( $request_uri, 0, 13 ) === '/wp-login.php' || substr( $request_uri, 0, 9 ) === '/wp-admin' ) {
        return;
    }

    // permitir REST API
    if ( substr( $request_uri, 0, 8 ) === '/wp-json' ) {
        return;
    }

    // Comprobar si el modo mantenimiento ha vencido
    $end_timestamp = (int) get_option( 'eg_maintenance_end', 0 );
    $now_timestamp = current_datetime()->getTimestamp();

    if ( $end_timestamp && $now_timestamp >= $end_timestamp ) {
        return;
    }

    // textos desde opciones (con fallback) y filtros por si alguien quiere personalizar por código
    $title   = get_option( 'eg_maintenance_title', 'Volvemos en breve 👋' );
    $message = get_option( 'eg_maintenance_message', 'Estamos realizando mejoras en la web.' );
    $bgcolor = sanitize_hex_color( get_option( 'eg_maintenance_bgcolor', '#0f172a' ) );
    if ( empty( $bgcolor ) ) {
        $bgcolor = '#0f172a';
    }

    $title   = apply_filters( 'eg_maintenance_title', $title );
    $message = apply_filters( 'eg_maintenance_message', $message );

    // cabeceras correctas
    status_header( 503 );
    $retry_after = $end_timestamp ? min( 3600, $end_timestamp - $now_timestamp ) : 3600;
    header( 'Retry-After: ' . max( 1, $retry_after ) );
    header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );

    // salida
    ?>
    <!doctype html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo esc_html( $title ); ?></title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <?php wp_head(); ?>
        <style>
            :root { color-scheme: light dark; }
            body {
                background: <?php echo esc_html( $bgcolor ); ?>;
                color: #fff;
                font-family: system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, sans-serif;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                text-align: center;
                padding: 1.5rem;
            }
            .box { max-width: 460px; }
            h1 { font-size: 2rem; margin-bottom: .5rem; }
            p { opacity: .75; line-height: 1.5; }
        </style>
    </head>
    <body>
        <div class="box">
            <?php if ( function_exists( 'the_custom_logo' ) && has_custom_logo() ) : ?>
                <div class="logo" style="margin-bottom:1rem;"><?php echo get_custom_logo(); ?></div>
            <?php endif; ?>
            <h1><?php echo esc_html( $title ); ?></h1>
            <p><?php echo nl2br( esc_html( $message ) ); ?></p>
        </div>
        <?php wp_footer(); ?>
    </body>
    </html>
    <?php
    exit;
});
