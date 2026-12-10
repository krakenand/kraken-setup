<?php
if (!defined('WP_UNINSTALL_PLUGIN')) exit;
delete_site_transient("kraken_setup_release_v1");
// No eliminar recursos de WordPress o Elementor.
