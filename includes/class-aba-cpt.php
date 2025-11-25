<?php
class ABA_CPT {

    public function __construct() {
        add_action( 'init', array( $this, 'register_cpt' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post', array( $this, 'save_meta_boxes' ) );
    }

    public function register_cpt() {
        register_post_type( 'ai_campaign', array(
            'labels' => array(
                'name' => 'Campaigns',
                'singular_name' => 'Campaign',
                'add_new' => 'New Campaign',
                'all_items' => 'All Campaigns',
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => 'auto-blogger-ai', // Parent menu slug
            'supports' => array( 'title' ),
        ));
    }

    public function enqueue_assets( $hook ) {
        $screen = get_current_screen();
        if ( $screen->post_type === 'ai_campaign' ) {
            wp_enqueue_style( 'aba-admin-css', ABA_URL . 'assets/css/admin-style.css', array(), ABA_VERSION );
            wp_enqueue_script( 'aba-admin-js', ABA_URL . 'assets/js/admin-campaign.js', array( 'jquery' ), ABA_VERSION, true );
        }
    }

    public function add_meta_boxes() {
        // Show boxes if creating new RSS or editing existing RSS
        $type = isset($_GET['type']) ? $_GET['type'] : '';
        if ( empty($type) && isset($_GET['post']) ) {
            $type = get_post_meta( $_GET['post'], 'campaign_type', true );
        }

        if ( $type === 'rss' ) {
            add_meta_box( 'aba_rss_main', 'RSS Feed Settings', array( $this, 'render_rss_box' ), 'ai_campaign', 'normal', 'high' );
            add_meta_box( 'aba_rss_filter', 'Filtering & Cleanup', array( $this, 'render_filter_box' ), 'ai_campaign', 'normal', 'default' );
            add_meta_box( 'aba_rss_ai', 'AI Rewriting', array( $this, 'render_ai_box' ), 'ai_campaign', 'normal', 'default' );
            add_meta_box( 'aba_rss_run', 'Automation', array( $this, 'render_run_box' ), 'ai_campaign', 'side', 'high' );
        }
    }

    // --- RENDERERS ---

    public function render_rss_box( $post ) {
        wp_nonce_field( 'aba_save', 'aba_nonce' );
        $url = get_post_meta( $post->ID, 'feed_url', true );
        $max = get_post_meta( $post->ID, 'max_posts', true ) ?: 10;
        $check_latest = get_post_meta( $post->ID, 'check_latest', true );
        $extraction = get_post_meta( $post->ID, 'extraction_method', true );
        $selector = get_post_meta( $post->ID, 'css_selector', true );

        echo '<input type="hidden" name="campaign_type" value="rss">';
        ?>
        <div class="aba-meta-box-row">
            <p><label><strong>Feed URL:</strong></label>
            <input type="url" name="feed_url" value="<?php echo esc_attr($url); ?>" class="widefat" required></p>
        </div>
        <div class="aba-meta-box-row">
            <p><label><strong>Content Extraction Method:</strong></label>
            <select name="extraction_method" class="widefat">
                <option value="auto" <?php selected($extraction, 'auto'); ?>>Auto Detect Content</option>
                <option value="selector" <?php selected($extraction, 'selector'); ?>>Use CSS Selector</option>
            </select></p>
            
            <p class="aba-selector-row" style="display:none;">
                <label>CSS Selector (e.g., <code>div.article-body</code>):</label>
                <input type="text" name="css_selector" value="<?php echo esc_attr($selector); ?>" class="widefat">
            </p>
        </div>
        <div class="aba-meta-box-row">
            <label><input type="checkbox" name="check_latest" value="1" <?php checked($check_latest, 1); ?>> Only check for new posts since last run</label>
        </div>
        <?php
    }

    public function render_filter_box( $post ) {
        $min_words = get_post_meta( $post->ID, 'min_words', true );
        $req_words = get_post_meta( $post->ID, 'required_keywords', true );
        $banned_words = get_post_meta( $post->ID, 'banned_keywords', true );
        $search_replace = get_post_meta( $post->ID, 'search_replace', true ); // Array
        ?>
        <div class="aba-meta-box-row">
            <p><label>Minimum Word Count:</label> <input type="number" name="min_words" value="<?php echo esc_attr($min_words); ?>" class="small-text"></p>
        </div>
        <div class="aba-meta-box-row">
            <p><label>Skip if DOES NOT contain these words (comma separated):</label>
            <textarea name="required_keywords" class="widefat" rows="2"><?php echo esc_textarea($req_words); ?></textarea></p>
            <p><label>Skip if DOES contain these words (comma separated):</label>
            <textarea name="banned_keywords" class="widefat" rows="2"><?php echo esc_textarea($banned_words); ?></textarea></p>
        </div>
        <div class="aba-meta-box-row">
            <label><strong>Search & Replace:</strong></label>
            <p><em>Format: search|replace (one per line)</em></p>
            <textarea name="search_replace" class="widefat" rows="4" placeholder="Old Brand|New Brand"><?php echo esc_textarea($search_replace); ?></textarea>
        </div>
        <?php
    }

    public function render_ai_box( $post ) {
        $enable = get_post_meta( $post->ID, 'enable_ai', true );
        $prompt = get_post_meta( $post->ID, 'ai_prompt', true );
        ?>
        <p><label><input type="checkbox" name="enable_ai" value="1" <?php checked($enable, 1); ?>> Enable AI Rewriting</label></p>
        <p><label>Prompt:</label><textarea name="ai_prompt" class="widefat" rows="5"><?php echo esc_textarea($prompt); ?></textarea></p>
        <?php
    }

    public function render_run_box( $post ) {
        $status = get_post_meta( $post->ID, 'campaign_status', true );
        $interval = get_post_meta( $post->ID, 'run_interval', true );
        ?>
        <p><label>Status:</label>
        <select name="campaign_status" class="widefat">
            <option value="active" <?php selected($status, 'active'); ?>>Active</option>
            <option value="paused" <?php selected($status, 'paused'); ?>>Paused</option>
        </select></p>
        <p><label>Frequency:</label>
        <select name="run_interval" class="widefat">
            <option value="hourly" <?php selected($interval, 'hourly'); ?>>Hourly</option>
            <option value="daily" <?php selected($interval, 'daily'); ?>>Daily</option>
        </select></p>
        <?php
    }

    public function save_meta_boxes( $post_id ) {
        if ( ! isset( $_POST['aba_nonce'] ) || ! wp_verify_nonce( $_POST['aba_nonce'], 'aba_save' ) ) return;
        
        $fields = [
            'campaign_type', 'feed_url', 'extraction_method', 'css_selector', 
            'check_latest', 'min_words', 'required_keywords', 'banned_keywords',
            'search_replace', 'enable_ai', 'ai_prompt', 'campaign_status', 'run_interval'
        ];

        foreach ( $fields as $field ) {
            if ( isset( $_POST[$field] ) ) {
                update_post_meta( $post_id, $field, sanitize_text_field( $_POST[$field] ) );
            } else {
                // Handle checkboxes
                if ( in_array( $field, ['check_latest', 'enable_ai'] ) ) update_post_meta( $post_id, $field, 0 );
            }
        }
    }
}