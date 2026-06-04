<?php
/**
 * Plugin Name: Swift HLS
 * Description: Lightweight, self-hosted Video.js replacement with Android Firefox compatibility.
 * Version: 1.4.4
 * Author: Oceaneye
 */

if (!defined('ABSPATH')) exit;

define('SWIFT_HLS_VERSION', '1.4.4');

// Legacy Shortcodes (Maintained for backwards compatibility)
add_shortcode('bzplayer', 'swift_hls_player');
add_shortcode('bzplayer_free', 'swift_hls_player');
add_shortcode('oeplayer', 'swift_hls_player');

// New Primary Shortcode
add_shortcode('swift_hls', 'swift_hls_player');

function swift_hls_register_assets() {
    wp_register_style('swift-hls-videojs-css', plugins_url('assets/video-js.min.css', __FILE__), [], SWIFT_HLS_VERSION);
    wp_register_script('swift-hls-videojs-js', plugins_url('assets/video.min.js', __FILE__), [], SWIFT_HLS_VERSION, true);
}
add_action('wp_enqueue_scripts', 'swift_hls_register_assets');

function swift_hls_player($atts) {
    $a = shortcode_atts(['hls' => '', 'poster' => '', 'autoplay' => 'true', 'muted' => 'true'], $atts);
    if (empty($a['hls'])) return '<div style="color:#fff;">Stream URL missing.</div>';

    wp_enqueue_style('swift-hls-videojs-css');
    wp_enqueue_script('swift-hls-videojs-js');

    $player_id = 'swift-hls-' . wp_generate_uuid4();
    $autoplay = strtolower($a['autoplay']) === 'true';
    $muted    = strtolower($a['muted']) === 'true';

    // Prepare config array. The apply_filters hook allows the future "Pro" addon 
    // to modify this array (e.g., adding watermarks, analytics, UI changes) without editing this core file.
    $videojs_config = apply_filters('swift_hls_player_config', [
        'responsive' => true,
        'fluid'      => true,
        'liveui'     => true,
        'autoplay'   => $autoplay,
        'muted'      => ($muted || $autoplay),
        'html5'      => [
            'vhs' => [
                'overrideNative' => true
            ],
            'nativeAudioTracks' => false,
            'nativeVideoTracks' => false
        ],
        // The FIX: Inject the source via JS to avoid Firefox race conditions
        'sources'    => [[
            'src'  => esc_url_raw($a['hls']),
            'type' => 'application/x-mpegURL'
        ]]
    ], $atts);

    ob_start();
    ?>

    <video id="<?php echo esc_attr($player_id); ?>" class="video-js vjs-default-skin vjs-fluid vjs-big-play-centered" controls preload="auto" playsinline <?php echo $autoplay ? 'autoplay' : ''; ?> <?php echo ($muted || $autoplay) ? 'muted' : ''; ?> <?php if (!empty($a['poster'])) : ?> poster="<?php echo esc_url($a['poster']); ?>" <?php endif; ?>>
    </video>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        
        // Safely pass the PHP configuration array into JavaScript
        const playerConfig = <?php echo wp_json_encode($videojs_config); ?>;
        const player = videojs('<?php echo esc_js($player_id); ?>', playerConfig);

        player.ready(function () {
            // Disable Right-Click
            player.el().addEventListener('contextmenu', function(e) { e.preventDefault(); }, false);
            
            // Attempt autoplay
            if (<?php echo $autoplay ? 'true' : 'false'; ?>) { 
                player.play().catch(function(error) {
                    console.debug('Autoplay blocked by mobile browser policy:', error);
                }); 
            }
        });
    });
    </script>
    
    <?php return ob_get_clean();
}