<?php
/**
 * Plugin Name: LW HTML Code Injector
 * Description: Añade dos campos por entrada/página/CPT para inyectar código en wp_head y justo después de la etiqueta <body>.
 * Version: 1.0.0
 * Author: Lucho Web
 * Author URI: https://luchoweb.dev
 * Text Domain: lw-html-code-injector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class LW_HTML_Code_Injector {

    const META_KEY_HEAD = '_lwhci_head_code';
    const META_KEY_BODY = '_lwhci_body_code';
    const NONCE_KEY = '_lwhci_nonce';

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post', array( $this, 'save_post' ), 10, 2 );

        // Frontend hooks
        add_action( 'wp_head', array( $this, 'print_head_code' ) );
        // Prefer wp_body_open; if theme does not support it we'll provide a graceful fallback.
        add_action( 'wp_body_open', array( $this, 'print_body_code' ) );
        add_action( 'wp_head', array( $this, 'maybe_print_body_fallback' ), 999 );
    }

    /**
     * Add meta boxes to all public post types (except attachments and revisions)
     */
    public function add_meta_boxes() {
        $args = array(
            'public'   => true,
        );
        $post_types = get_post_types( $args, 'names' );

        foreach ( $post_types as $ptype ) {
            if ( in_array( $ptype, array( 'attachment', 'revision', 'nav_menu_item' ), true ) ) {
                continue;
            }

            add_meta_box(
                'whbi_meta_box',
                __( 'Head & Body Injector', 'lw-html-code-injector' ),
                array( $this, 'render_meta_box' ),
                $ptype,
                'normal',
                'default'
            );
        }
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( basename( __FILE__ ), self::NONCE_KEY );

        $head = get_post_meta( $post->ID, self::META_KEY_HEAD, true );
        $body = get_post_meta( $post->ID, self::META_KEY_BODY, true );

        // Show a short description and two textareas
        ?>
        <p style="font-style:italic; margin-bottom:8px"><?php esc_html_e( 'Agrega aquí código HTML/JS/CSS para inyectar en <head> y justo después de <body>. Son opcionales y se renderizarán en el front-end sólo para esta entrada/página/CPT.', 'lw-html-code-injector' ); ?></p>

        <p>
            <label for="whbi_head_code"><strong><?php esc_html_e( 'Código para wp_head', 'lw-html-code-injector' ); ?></strong></label><br>
            <textarea id="whbi_head_code" name="whbi_head_code" rows="6" style="width:100%; font-family:monospace;"><?php echo esc_textarea( $head ); ?></textarea>
        </p>

        <p>
            <label for="whbi_body_code"><strong><?php esc_html_e( 'Código para justo después de &lt;body&gt;', 'lw-html-code-injector' ); ?></strong></label><br>
            <textarea id="whbi_body_code" name="whbi_body_code" rows="6" style="width:100%; font-family:monospace;"><?php echo esc_textarea( $body ); ?></textarea>
        </p>
        <p style="font-size:90%; color:#666"><?php esc_html_e( 'Nota: sólo usuarios con permiso de "unfiltered_html" podrán guardar HTML sin filtrar. Para otros se aplicará saneamiento básico.', 'lw-html-code-injector' ); ?></p>
        <?php
    }

    public function save_post( $post_id, $post ) {
        // Autosave, revision or invalid nonce -> bail
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }

        if ( ! isset( $_POST[ self::NONCE_KEY ] ) || ! wp_verify_nonce( $_POST[ self::NONCE_KEY ], basename( __FILE__ ) ) ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Head
        if ( isset( $_POST['whbi_head_code'] ) ) {
            $value = wp_unslash( $_POST['whbi_head_code'] );
            if ( current_user_can( 'unfiltered_html' ) ) {
                update_post_meta( $post_id, self::META_KEY_HEAD, $value );
            } else {
                update_post_meta( $post_id, self::META_KEY_HEAD, wp_kses_post( $value ) );
            }
        } else {
            delete_post_meta( $post_id, self::META_KEY_HEAD );
        }

        // Body
        if ( isset( $_POST['whbi_body_code'] ) ) {
            $value = wp_unslash( $_POST['whbi_body_code'] );
            if ( current_user_can( 'unfiltered_html' ) ) {
                update_post_meta( $post_id, self::META_KEY_BODY, $value );
            } else {
                update_post_meta( $post_id, self::META_KEY_BODY, wp_kses_post( $value ) );
            }
        } else {
            delete_post_meta( $post_id, self::META_KEY_BODY );
        }
    }

    /**
     * Echo head code when viewing singular content
     */
    public function print_head_code() {
        if ( ! is_singular() ) {
            return;
        }

        global $post;
        if ( ! $post ) {
            return;
        }

        $head = get_post_meta( $post->ID, self::META_KEY_HEAD, true );
        if ( empty( $head ) ) {
            return;
        }

        // Allow shortcodes inside
        $head = do_shortcode( $head );

        if ( current_user_can( 'unfiltered_html' ) ) {
            echo "\n<!-- WP Head Injector: post-{$post->ID} -->\n";
            echo $head . "\n";
        } else {
            echo "\n<!-- WP Head Injector (sanitized): post-{$post->ID} -->\n";
            echo wp_kses_post( $head ) . "\n";
        }
    }

    /**
     * Echo body code via wp_body_open (ideal)
     */
    public function print_body_code() {
        if ( ! is_singular() ) {
            return;
        }

        global $post;
        if ( ! $post ) {
            return;
        }

        $body = get_post_meta( $post->ID, self::META_KEY_BODY, true );
        if ( empty( $body ) ) {
            return;
        }

        $body = do_shortcode( $body );

        if ( current_user_can( 'unfiltered_html' ) ) {
            echo "\n<!-- WP Body Injector: post-{$post->ID} -->\n";
            echo $body . "\n";
        } else {
            echo "\n<!-- WP Body Injector (sanitized): post-{$post->ID} -->\n";
            echo wp_kses_post( $body ) . "\n";
        }
    }

    /**
     * Fallback: if theme doesn't call wp_body_open, try to inject body code as first element using a small JS
     * We only output this fallback if there is body code and the theme may not support wp_body_open.
     */
    public function maybe_print_body_fallback() {
        if ( ! is_singular() ) {
            return;
        }

        global $post;
        if ( ! $post ) {
            return;
        }

        $body = get_post_meta( $post->ID, self::META_KEY_BODY, true );
        if ( empty( $body ) ) {
            return;
        }

        // If wp_body_open exists in theme, nothing to do. But we cannot reliably detect whether theme calls it.
        // So output a tiny JS fallback that runs early and inserts the content if the body doesn't already contain our marker.

        $escaped = json_encode( $body ); // safe JS string

        // Only include fallback for users without unfiltered_html? No — output sanitized if needed.
        echo "\n<!-- WP Body Injector fallback (inserts after <body>) for post-{$post->ID} -->\n";
        ?>
        <script> (function(){
            try{
                var content = <?php echo $escaped; ?>;
                var marker = 'whbi-inserted-<?php echo (int) $post->ID; ?>';
                if (!document.body) return;
                // Avoid duplicate insertion
                if (document.getElementById(marker)) return;
                var wrapper = document.createElement('div');
                wrapper.id = marker;
                wrapper.innerHTML = content;
                // Insert as first child of body
                if (document.body.firstChild) document.body.insertBefore(wrapper, document.body.firstChild);
                else document.body.appendChild(wrapper);
            }catch(e){ console && console.log && console.log('WHBI fallback error', e); }
        })();</script>
        <?php
    }

}

new LW_HTML_Code_Injector();

// End of file
