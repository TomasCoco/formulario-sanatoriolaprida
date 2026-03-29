<?php
// Exit if accessed directly
if ( !defined( 'ABSPATH' ) ) exit;

// BEGIN ENQUEUE PARENT ACTION
// AUTO GENERATED - Do not modify or remove comment markers above or below:

if ( !function_exists( 'chld_thm_cfg_locale_css' ) ):
    function chld_thm_cfg_locale_css( $uri ){
        if ( empty( $uri ) && is_rtl() && file_exists( get_template_directory() . '/rtl.css' ) )
            $uri = get_template_directory_uri() . '/rtl.css';
        return $uri;
    }
endif;
add_filter( 'locale_stylesheet_uri', 'chld_thm_cfg_locale_css' );
         
if ( !function_exists( 'child_theme_configurator_css' ) ):
    function child_theme_configurator_css() {
        wp_enqueue_style( 'chld_thm_cfg_child', trailingslashit( get_stylesheet_directory_uri() ) . 'style.css', array( 'hello-elementor','hello-elementor','hello-elementor-theme-style','hello-elementor-header-footer' ) );
    }
endif;
add_action( 'wp_enqueue_scripts', 'child_theme_configurator_css', 10 );

// END ENQUEUE PARENT ACTION



// SHORTCODE PARA BUSCADOR DE PROFESIONALES
function buscador_profesionales_shortcode() {
  ob_start();
  ?>

  <form method="get" action="<?php echo home_url('/'); ?>" class="buscador-profesionales">
    <input type="hidden" name="post_type" value="profesional" />

    <?php
    $terms = get_terms(array(
      'taxonomy' => 'categoria_profesional', // <-- Cambiado de 'especialidad' a 'category'
      'hide_empty' => false,
    ));
    ?>

    <!-- SELECT DE ESPECIALIDAD -->
<div style="display: flex; flex-wrap: wrap; gap: 1.2rem;">
		  
    <select name="categoria" class="input-especialidad">
      <option value="">Todas las especialidades</option>
      <?php foreach ($terms as $term): ?>
        <option value="<?php echo esc_attr($term->slug); ?>" <?php selected($_GET['categoria'] ?? '', $term->slug); ?>>
          <?php echo esc_html($term->name); ?>
        </option>
      <?php endforeach; ?>
    </select>

    <!-- SELECT DE NOMBRE -->
<select name="profesional_slug" class="input-nombre">
  <option value="">Todos los profesionales</option>
</select>

 </div>

    <!-- BOTÓN -->
	  <div class="contenedor-buscar">
		  <button class="btn-buscar" type="submit">Buscar</button>
		  <button class="btn-limpiar">Limpiar</button>
	  </div>
	  
<script>
document.addEventListener('DOMContentLoaded', function () {
  const categoriaSelect = document.querySelector('.input-especialidad');
  const nombreSelect = document.querySelector('.input-nombre');

  categoriaSelect.addEventListener('change', function () {
    const categoria = this.value;

    // Limpiar y agregar "Todos"
    nombreSelect.innerHTML = '<option value="">Todos los profesionales</option>';

    if (categoria) {
      fetch(`<?php echo admin_url('admin-ajax.php'); ?>?action=obtener_profesionales_por_categoria&categoria=${categoria}`)
        .then(response => response.json())
        .then(data => {
          data.forEach(prof => {
            const option = document.createElement('option');
            option.value = prof.slug;
            option.textContent = prof.name;
            nombreSelect.appendChild(option);
          });
        });
    }
  });
});
</script>

    
  </form>

  <!-- MENSAJE DE ESTADO -->
  <div class="mensaje-estado-busqueda">
    Todavía no se ha realizado ninguna búsqueda.
  </div>

  <?php
  return ob_get_clean();
}
add_shortcode('buscador_profesionales', 'buscador_profesionales_shortcode');



//// FILTRAR POR CATEGORÍA
function filtrar_profesionales_por_categoria($query) {
  if (!is_admin() && $query->is_main_query() && $query->get('post_type') === 'profesional') {

    if (!empty($_GET['categoria'])) {
      $query->set('tax_query', array(
        array(
          'taxonomy' => 'categoria_profesional',
          'field'    => 'slug',
          'terms'    => sanitize_text_field($_GET['categoria']),
        )
      ));
    }
  }
}
add_action('pre_get_posts', 'filtrar_profesionales_por_categoria');


// Mostrar resultados en esa misma página
function resultados_profesionales_shortcode() {
  if (!isset($_GET['categoria']) && !isset($_GET['profesional_slug'])) {
    return '';
  }

  $args = [
    'post_type' => 'profesional',
    'posts_per_page' => -1,
  ];

  if (!empty($_GET['categoria'])) {
    $args['tax_query'] = [
      [
        'taxonomy' => 'categoria_profesional',
        'field'    => 'slug',
        'terms'    => sanitize_text_field($_GET['categoria']),
      ]
    ];
  }

  if (!empty($_GET['profesional_slug'])) {
    $args['name'] = sanitize_text_field($_GET['profesional_slug']);
  } elseif (!empty($_GET['s'])) {
    $args['s'] = sanitize_text_field($_GET['s']);
  }

  $query = new WP_Query($args);
  ob_start();

  if ($query->have_posts()) {
    echo '<div class="grid-profesionales">';
    while ($query->have_posts()) {
      $query->the_post();
      
      $imagen = get_the_post_thumbnail_url(get_the_ID(), 'medium') ?: 'https://via.placeholder.com/300x200?text=Sin+imagen';
      $titulo = get_the_title();
      
      $categorias = wp_get_post_terms(get_the_ID(), 'categoria_profesional');
      $especialidades = !is_wp_error($categorias) && !empty($categorias) 
        ? implode(', ', wp_list_pluck($categorias, 'name')) 
        : 'Sin especialidad';

      echo '
        <div class="card-profesional">
          <img src="' . esc_url($imagen) . '" alt="' . esc_attr($titulo) . '">
          <h3>' . esc_html($titulo) . '</h3>
          <p>' . esc_html($especialidades) . '</p>
		  <a href="#" style="color: #009480;"> Sacar turno </a>
        </div>
      ';
    }
    echo '</div>';
  } else {
    echo '<p>No se encontraron profesionales.</p>';
  }

  wp_reset_postdata();

  return ob_get_clean();
}

add_shortcode('resultados_profesionales', 'resultados_profesionales_shortcode');




function agregar_categorias_a_profesional() {
  register_taxonomy_for_object_type('category', 'profesional');
}
add_action('init', 'agregar_categorias_a_profesional');


// AJAX ENDPPOINT
add_action('wp_ajax_obtener_profesionales_por_categoria', 'obtener_profesionales_por_categoria');
add_action('wp_ajax_nopriv_obtener_profesionales_por_categoria', 'obtener_profesionales_por_categoria');

function obtener_profesionales_por_categoria() {
  $categoria_slug = sanitize_text_field($_GET['categoria']);

  $args = array(
    'post_type' => 'profesional',
    'posts_per_page' => -1,
    'tax_query' => array(
      array(
        'taxonomy' => 'categoria_profesional',
        'field' => 'slug',
        'terms' => $categoria_slug
      )
    )
  );

  $query = new WP_Query($args);

  $resultados = array();
  if ($query->have_posts()) {
    while ($query->have_posts()) {
      $query->the_post();
      $resultados[] = array(
       'slug' => get_post_field('post_name'), // slug del post, ej: "gonzalo-pozo"
  		'name' => get_the_title()              // título para mostrar en el select
      );
    }
  }

  wp_reset_postdata();

  wp_send_json($resultados);
}


/// TAXONOMÍA ESPECIAL PARA PROFESIONALES:
function registrar_taxonomia_categoria_profesional() {
    $labels = array(
        'name' => 'Categorías Profesionales',
        'singular_name' => 'Categoría Profesional',
        'search_items' => 'Buscar Categorías Profesionales',
        'all_items' => 'Todas las Categorías Profesionales',
        'edit_item' => 'Editar Categoría Profesional',
        'update_item' => 'Actualizar Categoría Profesional',
        'add_new_item' => 'Agregar Nueva Categoría Profesional',
        'new_item_name' => 'Nuevo Nombre de Categoría Profesional',
        'menu_name' => 'Categorías Profesionales',
    );

    $args = array(
        'labels' => $labels,
        'hierarchical' => true, // como categorías normales
        'show_ui' => true,
        'show_admin_column' => true,
        'rewrite' => array('slug' => 'categoria-profesional'),
    );

    register_taxonomy('categoria_profesional', 'profesional', $args);
}
add_action('init', 'registrar_taxonomia_categoria_profesional');




