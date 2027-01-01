<?php
/**
 * Plugin Name: GOSCA PC Builder
 * Description: GOSCA WooCommerce PC builder and component compatibility checks.
 * Version: 1.3.0
 */
/**
 * GOSCA PC Builder. Assign simple WooCommerce products to a matching category,
 * or set the product custom field _gosca_pc_type to a step key below.
 * Optional compatibility fields: _gosca_socket, _gosca_ram_type,
 * _gosca_form_factor, _gosca_supported_form_factors, _gosca_psu_watts,
 * _gosca_power_watts. WooCommerce attributes with the corresponding names
 * (socket, ram type, form factor, supported form factors) also work.
 */
function gosca_pc_steps() {
    return array(
        'case' => array('Case', array('pc-cases','cases','case','computer-cases'), true),
        'motherboard' => array('Motherboard', array('motherboards','motherboard'), true),
        'cpu' => array('Processor', array('processors','cpus','cpu','processor'), true),
        'memory' => array('Memory', array('memory','ram','memory-ram'), true),
        'gpu' => array('Graphics card', array('graphics-cards','gpus','gpu'), false),
        'storage' => array('Storage', array('storage','ssds','hard-drives','ssd'), true),
        'psu' => array('Power supply', array('power-supplies','psu','psus'), true),
        'cooler' => array('CPU cooler', array('cpu-coolers','coolers','cpu-cooler'), false),
    );
}
function gosca_pc_type($product) {
    $steps = gosca_pc_steps();
    $explicit = strtolower(trim((string) $product->get_meta('_gosca_pc_type')));
    if (isset($steps[$explicit])) return $explicit;
    $terms = wp_get_post_terms($product->get_id(), 'product_cat');
    if (is_wp_error($terms)) return '';
    $slugs = array();
    foreach ($terms as $term) {
        $slugs[] = $term->slug;
        foreach (get_ancestors($term->term_id, 'product_cat', 'taxonomy') as $id) {
            $ancestor = get_term($id, 'product_cat');
            if ($ancestor && !is_wp_error($ancestor)) $slugs[] = $ancestor->slug;
        }
    }
    $slugs = array_unique($slugs);
    if (array_intersect($slugs, array('notebook-memory','server-memory','apple-memory','external-ssds','enclosures','case-fans'))) return '';
    $map = array(
        'case'=>array('chassis','pc-cases','computer-cases'),
        'motherboard'=>array('motherboards'),
        'cpu'=>array('cpu','processors'),
        'memory'=>array('desktop-memory','memory-ram','ram','memory'),
        'gpu'=>array('graphics-cards','gpus'),
        'storage'=>array('solid-state-drives','hard-disk-drives','ssds','hard-drives'),
        'psu'=>array('power-supplies','psus'),
        'cooler'=>array('air-coolers','liquid-coolers','cpu-coolers')
    );
    foreach ($map as $key=>$matches) if (array_intersect($slugs,$matches)) return $key;
    return '';
}
function gosca_pc_field($product, $key, $attribute) {
    $value = $product->get_meta('_gosca_' . $key);
    if ($value === '' && $attribute) $value = $product->get_attribute($attribute);
    return trim((string) $value);
}
function gosca_pc_supplier_specs($product) {
    static $lookup = null;
    if ($lookup === null) {
        $file = __DIR__ . '/compatibility.json';
        $lookup = is_readable($file) ? json_decode(file_get_contents($file), true) : array();
        if (!is_array($lookup)) $lookup = array();
    }
    $sku = strtoupper(trim((string) $product->get_sku()));
    return isset($lookup[$sku]) ? $lookup[$sku] : array();
}
function gosca_pc_specs($product) {
    $supplier = gosca_pc_supplier_specs($product);
    $name = $product->get_name();
    $type = gosca_pc_type($product);
    $socket = gosca_pc_field($product,'socket','pa_socket') ?: gosca_pc_field($product,'socket','socket');
    $ram = gosca_pc_field($product,'ram_type','pa_ram-type') ?: gosca_pc_field($product,'ram_type','ram type');
    if (!$socket) $socket = $supplier['_gosca_socket'] ?? '';
    if (!$ram) $ram = $supplier['_gosca_ram_type'] ?? '';
    $psu = (float) $product->get_meta('_gosca_psu_watts') ?: (float) ($supplier['_gosca_psu_watts'] ?? 0);
    if (!$socket && in_array($type,array('cpu','motherboard'),true) && preg_match('/\b(AM[345]|LGA\s*(?:1151|1200|1700|1851|2066|2011)|sTRX4|TR4|sWRX8)\b/i',$name,$m)) $socket = $m[1];
    if (!$ram && in_array($type,array('memory','motherboard'),true) && preg_match('/\b(DDR[345])\b/i',$name,$m)) $ram = strtoupper($m[1]);
    if (!$psu && $type==='psu' && preg_match('/\b(\d{3,4})\s*W(?:att)?s?\b/i',$name,$m)) $psu = (float) $m[1];
    return array(
        'socket'=>$socket, 'ram'=>$ram, 'sku'=>strtoupper(trim((string)$product->get_sku())),
        'supported_cpu_skus'=>array_values(array_filter(array_map(function($v){return strtoupper(trim($v));}, preg_split('/[,;|\r\n]+/', (string)$product->get_meta('_gosca_supported_cpu_skus'))))),
        'cpu_support_complete'=>$product->get_meta('_gosca_cpu_support_complete') === 'yes',
        'form'=>gosca_pc_field($product,'form_factor','pa_form-factor') ?: gosca_pc_field($product,'form_factor','form factor') ?: ($supplier['_gosca_form_factor'] ?? ''),
        'supports'=>gosca_pc_field($product,'supported_form_factors','pa_supported-form-factors') ?: gosca_pc_field($product,'supported_form_factors','supported form factors') ?: ($supplier['_gosca_supported_form_factors'] ?? ''),
        'watts'=>(float) $product->get_meta('_gosca_power_watts'), 'psu'=>$psu,
        'gpu_mm'=>((float) $product->get_meta('_gosca_gpu_length_mm') ?: (float) ($supplier['_gosca_gpu_length_mm'] ?? 0)),
        'case_gpu_mm'=>((float) $product->get_meta('_gosca_max_gpu_length_mm') ?: (float) ($supplier['_gosca_max_gpu_length_mm'] ?? 0)),
        'cooler_mm'=>(float) $product->get_meta('_gosca_cooler_height_mm'),
        'case_cooler_mm'=>((float) $product->get_meta('_gosca_max_cooler_height_mm') ?: (float) ($supplier['_gosca_max_cooler_height_mm'] ?? 0)),
        'recommended_psu'=>(float) ($supplier['_gosca_recommended_psu'] ?? 0),
        'cooler_sockets'=>gosca_pc_field($product,'supported_sockets','supported sockets') ?: ($supplier['_gosca_cooler_sockets'] ?? '')
    );
}
function gosca_pc_norm($v) { return preg_replace('/[^a-z0-9]/', '', strtolower((string) $v)); }
function gosca_pc_form($v) {
    $n=gosca_pc_norm($v);
    $forms=array('matx'=>'microatx','uATX'=>'microatx','microatx'=>'microatx','microatxformfactor'=>'microatx',
        'mitx'=>'itx','miniitx'=>'itx','itx'=>'itx','eatx'=>'extendedatx','extendedatx'=>'extendedatx');
    $forms=array_change_key_case($forms,CASE_LOWER);
    return isset($forms[$n]) ? $forms[$n] : $n;
}
function gosca_pc_ram($v) {
    return preg_match('/\bDDR([345])\b/i',(string)$v,$m) ? 'ddr'.$m[1] : '';
}
function gosca_pc_issues($items) {
    $errors=array(); $notes=array(); $s=array();
    foreach ($items as $key=>$p) $s[$key]=gosca_pc_specs($p);
    if (isset($s['motherboard'],$s['cpu'])) {
        $board=$s['motherboard']; $cpu=$s['cpu'];
        $a=gosca_pc_norm($board['socket']); $b=gosca_pc_norm($cpu['socket']);
        $listed=$cpu['sku'] && in_array($cpu['sku'],$board['supported_cpu_skus'],true);
        if ($a && $b && $a!==$b) $errors[]='Processor and motherboard sockets do not match.';
        elseif ($cpu['sku'] && $board['supported_cpu_skus'] && $board['cpu_support_complete'] && !$listed)
            $errors[]='This CPU is not in the recorded motherboard support list.';
        elseif (!$a || !$b) $notes[]='Confirm CPU and motherboard socket compatibility with GOSCA.';
        else $notes[]='Socket matches. Confirm the motherboard CPU support list and BIOS version with GOSCA.';
    }
    if (isset($s['motherboard'],$s['memory'])) {
        $a=gosca_pc_ram($s['motherboard']['ram']); $b=gosca_pc_ram($s['memory']['ram']);
        if ($a && $b && $a!==$b) $errors[]='Memory and motherboard RAM types do not match.';
        elseif (!$a || !$b) $notes[]='Confirm memory type compatibility with GOSCA.';
    }
    if (isset($s['case'],$s['motherboard'])) {
        $supported=$s['case']['supports']; $form=gosca_pc_form($s['motherboard']['form']);
        if ($supported && $form) {
            $list=array_map('gosca_pc_form',preg_split('/[,|;]+/',$supported));
            if (!in_array($form,$list,true)) $errors[]='The motherboard form factor does not fit the case.';
        } else $notes[]='Confirm case and motherboard dimensions with GOSCA.';
    }
    if (isset($s['psu'])) {
        $capacity=$s['psu']['psu']; $draw=0; $known=false;
        if ($capacity && !empty($s['gpu']['recommended_psu']) && $capacity < $s['gpu']['recommended_psu']) $notes[]='Power supply is below the graphics card manufacturer recommendation. Confirm the full build power requirement with GOSCA.';
        foreach (array('cpu','gpu') as $k) if (isset($s[$k]) && $s[$k]['watts']>0) { $draw+=$s[$k]['watts']; $known=true; }
        if ($capacity>0 && $known && $capacity<$draw+100) $errors[]='Power supply may be too small: allow at least 100 W above the listed CPU and GPU draw.';
        if (!$capacity || !$known || (isset($s['cpu']) && !$s['cpu']['watts']) || (isset($s['gpu']) && !$s['gpu']['watts'])) $notes[]='Confirm power supply capacity with GOSCA.';
    }
    if (isset($s['cpu'],$s['cooler'])) {
        $socket=gosca_pc_norm($s['cpu']['socket']); $supported=$s['cooler']['cooler_sockets'];
        if ($socket && $supported) {
            $list=array_map('gosca_pc_norm',preg_split('/[,|;\/]+/',$supported));
            if (!in_array($socket,$list,true)) $errors[]='The CPU cooler does not support the processor socket.';
        } else $notes[]='Confirm CPU cooler socket support with GOSCA.';
    }
    foreach (array(array('gpu','gpu_mm','case_gpu_mm','Graphics card exceeds the case clearance.','Confirm graphics card clearance with GOSCA.'),
                   array('cooler','cooler_mm','case_cooler_mm','CPU cooler exceeds the case height clearance.','Confirm cooler clearance with GOSCA.')) as $rule) {
        if (!isset($s['case'],$s[$rule[0]])) continue;
        $size=$s[$rule[0]][$rule[1]]; $limit=$s['case'][$rule[2]];
        if ($size>0 && $limit>0) { if ($size>$limit) $errors[]=$rule[3]; }
        else $notes[]=$rule[4];
    }
    return array($errors,array_values(array_unique($notes)));
}
function gosca_pc_assets() {
    global $post;
    if (is_page('pc-builder') || ($post && has_shortcode($post->post_content,'gosca_pc_builder'))) {
        $uri=plugin_dir_url(__FILE__);
        wp_enqueue_style('gosca-pc-builder',$uri . 'gosca-pc-builder.css',array(),'1.3');
        wp_enqueue_script('gosca-pc-builder',$uri . 'gosca-pc-builder.js',array(),'1.3',true);
    }
}
add_action('wp_enqueue_scripts','gosca_pc_assets');
function gosca_pc_shortcode() {
    if (!function_exists('wc_get_products')) return '<p>The shop is currently unavailable.</p>';
    $steps=gosca_pc_steps(); $catalog=array(); $labels=array();
    foreach ($steps as $key=>$step) { $catalog[$key]=array(); $labels[$key]=array('label'=>$step[0],'required'=>$step[2]); }
    $products=wc_get_products(array(
        'status'=>'publish','type'=>'simple','limit'=>-1,'return'=>'objects',
        'stock_status'=>'instock',
        'category'=>array('chassis','pc-cases','computer-cases','cpu','processors','motherboards','memory','ram','memory-ram','graphics-cards','gpus','solid-state-drives','hard-disk-drives','ssds','hard-drives','power-supplies','psus','air-coolers','liquid-coolers','cpu-coolers')
    ));
    foreach ($products as $p) {
        $type=gosca_pc_type($p);
        if (!$type || !$p->is_purchasable() || $p->get_stock_status()!=='instock' || !$p->has_enough_stock(1) || $p->get_price()==='') continue;
        $catalog[$type][]=array('id'=>$p->get_id(),'name'=>$p->get_name(),'price'=>(float) wc_get_price_to_display($p),'image'=>wp_get_attachment_image_url($p->get_image_id(),'woocommerce_thumbnail') ?: wc_placeholder_img_src(),'spec'=>gosca_pc_specs($p));
    }
    $payload=array('steps'=>$labels,'catalog'=>$catalog,'currency'=>get_woocommerce_currency());
    ob_start(); ?>
    <div class="gosca-pc" id="gosca-pc">
      <div class="gosca-pc-kicker">GOSCA SHOP / CUSTOM BUILDS</div>
      <h1>Build your PC</h1>
      <p>Choose your components, review compatibility and add your build to your cart.</p>
      <script type="application/json" class="gosca-pc-data"><?php echo wp_json_encode($payload, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?></script>
      <div class="gosca-pc-layout">
        <div class="gosca-pc-main">
          <div class="gosca-pc-steps" aria-label="Build steps"></div>
          <div class="gosca-pc-options"></div>
          <div class="gosca-pc-nav"><button type="button" class="pc-prev">Back</button><button type="button" class="pc-next">Next component</button></div>
        </div>
        <aside class="gosca-pc-summary">
          <h2>Your build</h2><div class="gosca-pc-selected"></div>
          <div class="gosca-pc-total"></div><div class="gosca-pc-message" aria-live="polite"></div>
          <form method="post" class="gosca-pc-form">
            <?php wp_nonce_field('gosca_pc_add','gosca_pc_nonce'); ?>
            <input type="hidden" name="gosca_pc_build" value="">
            <button type="submit" class="pc-order" disabled>Add build to cart</button>
          </form>
        </aside>
      </div>
    </div>
    <?php return ob_get_clean();
}
add_shortcode('gosca_pc_builder','gosca_pc_shortcode');
function gosca_pc_add() {
    if (empty($_POST['gosca_pc_build']) || !function_exists('WC')) return;
    if (empty($_POST['gosca_pc_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['gosca_pc_nonce'])),'gosca_pc_add')) {
        wc_add_notice('Please reload the builder and try again.','error'); return;
    }
    $raw=json_decode(wp_unslash($_POST['gosca_pc_build']),true);
    if (!is_array($raw)) { wc_add_notice('Invalid build.','error'); return; }
    $items=array();
    foreach (gosca_pc_steps() as $key=>$step) {
        $id=isset($raw[$key]) ? absint($raw[$key]) : 0;
        if (!$id) { if ($step[2]) { wc_add_notice('Please select every required component.','error'); return; } continue; }
        $p=wc_get_product($id);
        if (!$p || !$p->is_type('simple') || $p->get_status()!=='publish' || gosca_pc_type($p)!==$key || !$p->is_purchasable() || !$p->is_in_stock() || !$p->has_enough_stock(1) || $p->get_price()==='') {
            wc_add_notice('A selected component is no longer available. Please choose another.','error'); return;
        }
        $items[$key]=$p;
    }
    list($errors,$notes)=gosca_pc_issues($items);
    if ($errors) { wc_add_notice(implode(' ', $errors),'error'); return; }
    if (!WC()->cart) wc_load_cart();
    $group=wp_generate_uuid4(); $added=array();
    foreach ($items as $key=>$p) {
        $cart_key=WC()->cart->add_to_cart($p->get_id(),1,0,array(),array('gosca_build_id'=>$group,'gosca_component'=>$key));
        if (!$cart_key) {
            foreach ($added as $k) WC()->cart->remove_cart_item($k);
            wc_add_notice('The build could not be added. Please check availability and try again.','error'); return;
        }
        $added[]=$cart_key;
    }
    wc_add_notice('Your PC build was added to the cart. Review your components before checkout.','success');
    wp_safe_redirect(wc_get_cart_url()); exit;
}
add_action('template_redirect','gosca_pc_add');
add_filter('woocommerce_get_item_data',function($data,$item) {
    if (!empty($item['gosca_build_id'])) $data[]=array('key'=>'GOSCA PC build','value'=>substr($item['gosca_build_id'],0,8));
    return $data;
},10,2);
add_action('woocommerce_checkout_create_order_line_item',function($item,$cart_key,$values,$order) {
    if (!empty($values['gosca_build_id'])) $item->add_meta_data('GOSCA PC build',substr($values['gosca_build_id'],0,8),true);
},10,4);
