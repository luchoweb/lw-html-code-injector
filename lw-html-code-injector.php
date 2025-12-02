<?php
/**
 * Plugin Name: LW HTML Code Injector
 * Description: Añade dos campos por entrada/página/CPT para inyectar código en wp_head y justo después de la etiqueta &lt;body&gt; (wp_body_open). Opcional por post. Pensado con sanitizado y restricciones por seguridad.
 * Version: 1.0.0
 * Author: Lucho Web
 * Author URI: https://luchoweb.dev
 * Text Domain: lw-html-code-injector
 *
 * IMPORTANT SECURITY NOTE:_lwhci
 * - Por defecto el fallback JS para insertar contenido justo después de &lt;body&gt; está DESACTIVADO.
 *   Define LWHCI_ENABLE_BODY_FALLBACK como true en wp-config.php si realmente lo necesitas:
 *     define( 'LWHCI_ENABLE_BODY_FALLBACK', true );
 *
 * - La meta box se muestra sólo a usuarios con capability 'unfiltered_html' o 'manage_options' (administradores).
 *   Usuarios sin 'unfiltered_html' verán su HTML sanitizado mediante una lista conservadora de tags/attrs.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fallback toggle: por defecto false (desactivado).
 * Permite activarlo mediante define en wp-config.php si el admin lo desea.
 */
if ( ! defined( 'LWHCI_ENABLE_BODY_FALLBACK' ) ) {
	define( 'LWHCI_ENABLE_BODY_FALLBACK', false );
}

class LW_HTML_Code_Injector {

	const META_KEY_HEAD  = '_lLWHCI_head_code';
	const META_KEY_BODY  = '_lLWHCI_body_code';
	const META_KEY_LOG   = '_lLWHCI_meta_log';
	const NONCE_KEY      = '_lLWHCI_nonce';
	const META_BOX_ID    = 'LWHCI_meta_box';

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save_post' ), 10, 2 );

		// Frontend hooks
		add_action( 'wp_head', array( $this, 'print_head_code' ) );
		add_action( 'wp_body_open', array( $this, 'print_body_code' ) );

		// Fallback: only if explicitly enabled
		if ( LWHCI_ENABLE_BODY_FALLBACK ) {
			add_action( 'wp_head', array( $this, 'maybe_print_body_fallback' ), 999 );
		}
	}

	/**
	 * Añade meta boxes sólo si el usuario actual tiene permiso adecuado.
	 * Visible para administradores (manage_options) o quienes tengan unfiltered_html.
	 */
	public function add_meta_boxes() {
		// Early exit si no puede editar posts en general
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$show_meta_box = current_user_can( 'unfiltered_html' ) || current_user_can( 'manage_options' );
		if ( ! $show_meta_box ) {
			// No mostrar a usuarios que no sean administradores o que no tengan unfiltered_html
			return;
		}

		$args = array( 'public' => true );
		$post_types = get_post_types( $args, 'names' );

		foreach ( $post_types as $ptype ) {
			if ( in_array( $ptype, array( 'attachment', 'revision', 'nav_menu_item' ), true ) ) {
				continue;
			}

			add_meta_box(
				self::META_BOX_ID,
				__( 'LW HTML Code Injector', 'lw-html-code-injector' ),
				array( $this, 'render_meta_box' ),
				$ptype,
				'normal',
				'default'
			);
		}
	}

	/**
	 * Render meta box
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( basename( __FILE__ ), self::NONCE_KEY );

		$head = get_post_meta( $post->ID, self::META_KEY_HEAD, true );
		$body = get_post_meta( $post->ID, self::META_KEY_BODY, true );

		// Mostrar aviso sobre capacidades
		?>
		<p style="font-style:italic; margin-bottom:8px">
			<?php esc_html_e( 'Agrega código HTML/JS/CSS para inyectar en wp_head y justo después de <body>. Sólo usuarios con permisos adecuados pueden guardar HTML sin filtrar.', 'lw-html-code-injector' ); ?>
		</p>

		<p>
			<label for="LWHCI_head_code"><strong><?php esc_html_e( 'Código para wp_head', 'lw-html-code-injector' ); ?></strong></label><br>
			<textarea id="LWHCI_head_code" name="LWHCI_head_code" rows="6" style="width:100%; font-family:monospace;"><?php echo esc_textarea( $head ); ?></textarea>
		</p>

		<p>
			<label for="LWHCI_body_code"><strong><?php esc_html_e( 'Código para justo después de &lt;body&gt;', 'lw-html-code-injector' ); ?></strong></label><br>
			<textarea id="LWHCI_body_code" name="LWHCI_body_code" rows="6" style="width:100%; font-family:monospace;"><?php echo esc_textarea( $body ); ?></textarea>
		</p>

		<p style="font-size:90%; color:#666">
			<?php
			printf(
				/* translators: 1: fallback define name */
				esc_html__( 'Fallback JS para themes sin wp_body_open está %s. Para activarlo, define %s en wp-config.php con true.', 'lw-html-code-injector' ),
				( LWHCI_ENABLE_BODY_FALLBACK ? esc_html__( 'ACTIVO', 'lw-html-code-injector' ) : esc_html__( 'DESACTIVADO', 'lw-html-code-injector' ) ),
				'<code>LWHCI_ENABLE_BODY_FALLBACK</code>'
			);
			?>
		</p>

		<?php
		// Mostrar registro simple (autor/fecha) si existe
		$log = get_post_meta( $post->ID, self::META_KEY_LOG, true );
		if ( $log && is_array( $log ) ) {
			echo '<hr style="border:none;border-top:1px solid #eee;margin:10px 0;">';
			echo '<div style="font-size:90%;color:#444">';
			echo '<strong>' . esc_html__( 'Última modificación de snippets:', 'lw-html-code-injector' ) . '</strong><br>';
			if ( ! empty( $log['user_id'] ) ) {
				$user = get_userdata( $log['user_id'] );
				$name = $user ? $user->display_name : esc_html__( 'Usuario desconocido', 'lw-html-code-injector' );
				echo esc_html( $name ) . ' — ';
			}
			if ( ! empty( $log['time'] ) ) {
				echo esc_html( $log['time'] );
			}
			echo '</div>';
		}
	}

	/**
	 * Guardado de post: aplica sanitizado centralizado y guarda log simple.
	 */
	public function save_post( $post_id, $post ) {
		// Autosave / revisiones / nonce / permisos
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

		// HEAD
		if ( isset( $_POST['LWHCI_head_code'] ) ) {
			$value = wp_unslash( $_POST['LWHCI_head_code'] );
			$value = $this->LWHCI_sanitize_value_on_save( $value );
			update_post_meta( $post_id, self::META_KEY_HEAD, $value );
		} else {
			delete_post_meta( $post_id, self::META_KEY_HEAD );
		}

		// BODY
		if ( isset( $_POST['LWHCI_body_code'] ) ) {
			$value = wp_unslash( $_POST['LWHCI_body_code'] );
			$value = $this->LWHCI_sanitize_value_on_save( $value );
			update_post_meta( $post_id, self::META_KEY_BODY, $value );
		} else {
			delete_post_meta( $post_id, self::META_KEY_BODY );
		}

		// Log simple: usuario y hora
		$log = array(
			'user_id' => get_current_user_id(),
			'time'    => current_time( 'mysql' ),
		);
		update_post_meta( $post_id, self::META_KEY_LOG, $log );
	}

	/**
	 * Sanitiza el valor al guardar:
	 * - Si el usuario tiene unfiltered_html, lo devuelve tal cual.
	 * - Si no, elimina atributos on* y aplica wp_kses con lista conservadora.
	 */
	private function LWHCI_sanitize_value_on_save( $value ) {
		// Normalizar a string
		$value = (string) $value;

		if ( current_user_can( 'unfiltered_html' ) ) {
			return $value;
		}

		// 1) Quitar event handlers tipo onclick="..." onmouseover='...' (simple pero efectivo)
		$value = preg_replace( '/\s*on\w+\s*=\s*(["\']).*?\\1/si', '', $value );

		// 2) Eliminar tags peligrosos por completo (script, iframe, form, input, object, embed)
		// Reemplazamos por cadena vacía para eliminar su contenido completo en la mayoría de casos.
		$danger_tags = array( 'script', 'iframe', 'form', 'input', 'button', 'object', 'embed', 'link', 'meta', 'style' );
		foreach ( $danger_tags as $tag ) {
			// elimina <tag ...>...</tag> y <tag .../>
			$value = preg_replace( '#<' . $tag . '\b.*?>.*?</' . $tag . '>#is', '', $value );
			$value = preg_replace( '#<' . $tag . '\b.*?/?\>#is', '', $value );
		}

		// 3) Aplicar wp_kses con lista conservadora de tags y attrs
		$allowed_tags = array(
			'a'           => array( 'href' => true, 'title' => true, 'rel' => true, 'target' => true ),
			'p'           => array(),
			'br'          => array(),
			'strong'      => array(),
			'em'          => array(),
			'ul'          => array(),
			'ol'          => array(),
			'li'          => array(),
			'img'         => array( 'src' => true, 'alt' => true, 'width' => true, 'height' => true ),
			'figure'      => array(),
			'figcaption'  => array(),
			'blockquote'  => array( 'cite' => true ),
			'span'        => array( 'class' => true ),
			'div'         => array( 'class' => true ),
			'iframe'      => array(), // intencionalmente vacío: será deshabilitado por patterns previos
		);

		$value = wp_kses( $value, $allowed_tags );

		return $value;
	}

	/**
	 * Imprime el código guardado para wp_head (si existe) en singular pages/posts.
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

		// Shortcodes permitidos
		$head = do_shortcode( $head );

		// Si el usuario actual tiene unfiltered_html, dejamos el output tal cual (esto afecta sólo a la salida, no al guardado).
		// Dado que sanitizamos al guardar para la mayoría, esto es seguro.
		echo "\n<!-- LW HTML Code Injector: head (post-{$post->ID}) -->\n";
		echo $head . "\n";
	}

	/**
	 * Imprime el código guardado justo después de body (wp_body_open)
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

		echo "\n<!-- LW HTML Code Injector: body (post-{$post->ID}) -->\n";
		echo $body . "\n";
	}

	/**
	 * Fallback JS: inserta el contenido como primer child de body si el theme no llama wp_body_open.
	 * Solo se ejecuta si LWHCI_ENABLE_BODY_FALLBACK == true.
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

		// Para seguridad añadimos una versión ya sanitizada de la salida (aunque debería estarlo al guardar)
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			$body_for_js = $this->LWHCI_sanitize_value_on_save( $body );
		} else {
			$body_for_js = $body;
		}

		// JSON encode para incrustar en JS
		$escaped = wp_json_encode( $body_for_js ); // safe
		$post_id = (int) $post->ID;

		echo "\n<!-- LW HTML Code Injector fallback (post-{$post_id}) -->\n";
		?>
		<script>
		(function(){
			try{
				var content = <?php echo $escaped; ?>;
				var marker = 'lwci-inserted-<?php echo $post_id; ?>';
				if (!document.body) return;
				if (document.getElementById(marker)) return;
				var wrapper = document.createElement('div');
				wrapper.id = marker;
				// Insert sanitized content
				wrapper.innerHTML = content;
				if (document.body.firstChild) document.body.insertBefore(wrapper, document.body.firstChild);
				else document.body.appendChild(wrapper);
			}catch(e){ console && console.log && console.log('LWCI fallback error', e); }
		})();
		</script>
		<?php
	}

} // end class

new LW_HTML_Code_Injector();
