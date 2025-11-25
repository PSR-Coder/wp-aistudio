<?php
class ABA_Cron {
    public function __construct() {
        add_action( 'init', function() {
            if ( ! wp_next_scheduled( 'aba_cron_event' ) ) {
                wp_schedule_event( time(), 'hourly', 'aba_cron_event' );
            }
        });
        add_action( 'aba_cron_event', array( $this, 'dispatch_campaigns' ) );
    }

    public function dispatch_campaigns() {
        $campaigns = get_posts( array(
            'post_type' => 'ai_campaign',
            'posts_per_page' => -1,
            'meta_key' => 'campaign_status',
            'meta_value' => 'active'
        ));

        foreach ( $campaigns as $campaign ) {
            $interval = get_post_meta( $campaign->ID, 'run_interval', true ); // hourly or daily
            $last_run = get_post_meta( $campaign->ID, 'last_run_timestamp', true );

            $should_run = false;

            if ( empty($last_run) ) {
                $should_run = true;
            } else {
                $time_diff = time() - $last_run;
                if ( $interval === 'hourly' && $time_diff >= 3600 ) $should_run = true;
                if ( $interval === 'daily' && $time_diff >= 86400 ) $should_run = true;
            }

            if ( $should_run ) {
                ABA_RSS_Engine::run_campaign( $campaign->ID );
            }
        }
    }
}