# GOSCA PC Builder

A WooCommerce plugin for building custom PCs from in-stock products. Customers select components, see compatibility feedback and add the build to their cart.

## Features

- Checks CPU and motherboard sockets, RAM generation and case motherboard fit.
- Checks cooler socket support and GPU and cooler clearance when specifications are available.
- Reviews power supply capacity and flags GPU manufacturer PSU recommendations.
- Rechecks the selected build on the server when adding it to the cart.
- Uses a bundled SKU lookup of 257 component specification entries from the supplied Syntech catalogue snapshot. WooCommerce product fields can override the lookup.

## Installation

1. Place the plugin files inside a `gosca-pc-builder` folder and zip that folder.
2. In WordPress, go to **Plugins → Add Plugin → Upload Plugin** and install the ZIP.
3. Activate the plugin with WooCommerce active.
4. Add `[gosca_pc_builder]` to a page using a shortcode block or Elementor Shortcode widget.

## Product data

The builder uses product categories to identify components. Set `_gosca_pc_type` on a product to explicitly select a type: `case`, `motherboard`, `cpu`, `memory`, `gpu`, `storage`, `psu` or `cooler`.

Optional product custom fields include `_gosca_socket`, `_gosca_ram_type`, `_gosca_form_factor`, `_gosca_supported_form_factors`, `_gosca_psu_watts`, `_gosca_power_watts`, `_gosca_gpu_length_mm`, `_gosca_max_gpu_length_mm`, `_gosca_cooler_height_mm`, `_gosca_max_cooler_height_mm` and `_gosca_supported_sockets`.

For exact CPU model checks, set `_gosca_supported_cpu_skus` on the motherboard to a comma-separated list of CPU SKUs. Set `_gosca_cpu_support_complete` to `yes` only when the list is complete.

## Limitations

Matching sockets alone does not establish BIOS support. Confirm the exact motherboard revision and BIOS version with the manufacturer. Missing specifications require manual review. Refresh `compatibility.json` as supplier specifications change.

## Version

1.3.0
