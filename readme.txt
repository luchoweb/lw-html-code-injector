=== LW HTML Code Injector ===
Contributors: luchoweb
Donate link: https://luchoweb.dev
Tags: head, body, inject, scripts, custom code, tracking, html, snippets
Requires at least: 5.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Plugin que permite inyectar código HTML/JS/CSS en wp_head y justo después del <body> tag (wp_body_open) por cada post, página o CPT. Autor: Lucho Web (luchoweb.dev)

== Description ==

**LW HTML Code Injector** añade una meta box en entradas, páginas y cualquier *custom post type* público para permitir insertar código personalizado en dos lugares:

1. **wp_head** — ideal para scripts, estilos, etiquetas meta o herramientas de tracking puntuales.
2. **wp_body_open** — perfecto para píxeles de seguimiento, banners o HTML que debe ir apenas se abre `<body>`.

Los campos son **opcionales y por post**, útiles para snippets específicos sin afectar todo el sitio.

Incluye además un fallback con JavaScript por si el tema no ejecuta `wp_body_open`.

Pensado para desarrolladores, marketers o implementadores que necesitan insertar fragmentos de manera precisa y controlada sin usar plugins gigantescos.

== Features ==

- Dos textareas por entrada/página/CPT:
  - Código para `wp_head`
  - Código para `wp_body_open`
- Soporte para:
  - HTML
  - CSS
  - JavaScript
  - Shortcodes
- Fallback opcional cuando el tema no usa `wp_body_open`
- Solo usuarios con `unfiltered_html` pueden guardar código sin filtrar
- Meta boxes limpias y fáciles de usar
- Compatible con cualquier tema
- No afecta nada cuando no se agregan snippets

== Installation ==

1. Descarga el archivo ZIP del plugin.
2. Sube el contenido a `/wp-content/plugins/lw-html-code-injector/`
   o instálalo desde el panel de WordPress → Plugins → Añadir nuevo → Subir plugin.
3. Activa el plugin.
4. Edita cualquier post, página o CPT público.
5. Busca la meta box **Head & Body Injector** y escribe tu código.

== Frequently Asked Questions ==

= ¿Afecta al rendimiento del sitio? =  
No, solo imprime el código cuando la entrada o página tiene contenido en los campos. El plugin no carga assets propios.

= ¿Puedo insertar scripts de terceros como Google Tag Manager, Meta Pixel, etc.? =  
Sí, siempre que tu rol tenga permiso `unfiltered_html`.

= ¿Qué pasa si mi tema no implementa wp_body_open? =  
El plugin incluye un fallback que inserta el contenido mediante JavaScript justo después del `<body>`.

= ¿Funciona en Custom Post Types? =  
Sí, incluye todos los CPT públicos automáticamente.

== Changelog ==

= 1.0.0 =
* Primera versión estable.
* Inserción de código en wp_head y wp_body_open.
* Meta boxes para todos los post types públicos.
* Fallback para temas sin wp_body_open.
* Sanitización según permisos del usuario.
* Shortcodes permitidos.

== Upgrade Notice ==

= 1.0.0 =
Versión inicial del plugin. No hay cambios previos.

== License ==

Este plugin es software libre licenciado bajo **GPLv2 o posterior**.
