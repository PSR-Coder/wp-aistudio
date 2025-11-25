<?php
class ABA_RSS_Engine {

    public static function run_campaign( $campaign_id ) {
        $feed_url = get_post_meta( $campaign_id, 'feed_url', true );
        $check_latest = get_post_meta( $campaign_id, 'check_latest', true );
        $last_run_time = get_post_meta( $campaign_id, 'last_run_timestamp', true ) ?: 0;

        include_once( ABSPATH . WPINC . '/feed.php' );
        $rss = fetch_feed( $feed_url );
        
        if ( is_wp_error( $rss ) ) return;

        $items = $rss->get_items( 0, 10 ); // Limit to 10 per run to prevent timeout

        foreach ( $items as $item ) {
            
            // 1. Date Check (If enabled)
            if ( $check_latest ) {
                $item_date = $item->get_date( 'U' );
                if ( $item_date && $item_date <= $last_run_time ) {
                    continue; // Skip old items
                }
            }

            // 2. Deduplication (GUID check)
            $guid = $item->get_id();
            if ( self::post_exists_by_guid( $campaign_id, $guid ) ) continue;

            // 3. Scrape Full Content
            $link = $item->get_permalink();
            $content = self::scrape_full_content( $link, $campaign_id );
            
            // Fallback if scrape fails
            if ( empty( trim($content) ) ) $content = $item->get_content();

            // 4. Send to Processor
            $processor = new ABA_Processor();
            $processor->process_post( $campaign_id, [
                'title' => $item->get_title(),
                'content' => $content,
                'guid' => $guid,
                'link' => $link
            ]);
        }

        // Update Last Run Time
        update_post_meta( $campaign_id, 'last_run_timestamp', time() );
    }

    private static function post_exists_by_guid( $campaign_id, $guid ) {
        global $wpdb;
        $query = "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = 'aba_guid' AND meta_value = %s";
        return $wpdb->get_var( $wpdb->prepare( $query, $guid ) );
    }

    private static function scrape_full_content( $url, $campaign_id ) {
        $method = get_post_meta( $campaign_id, 'extraction_method', true );
        $selector = get_post_meta( $campaign_id, 'css_selector', true );
        
        $response = wp_remote_get( $url, array('timeout' => 15) );
        if ( is_wp_error( $response ) ) return '';

        $html = wp_remote_retrieve_body( $response );
        if ( empty($html) ) return '';

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML( $html );
        libxml_clear_errors();
        $xpath = new DOMXPath( $dom );

        $content = '';

        if ( $method === 'selector' && $selector ) {
            // Convert CSS class selector (.classname) to XPath
            // Simplified: assumes basic class selector for now.
            $clean_selector = str_replace('.', '', $selector);
            $nodes = $xpath->query("//*[contains(@class, '$clean_selector')]");
        } else {
            // Auto-detect
            $nodes = $xpath->query("//article | //div[contains(@class, 'content')] | //div[contains(@class, 'post-body')]");
        }

        if ( $nodes && $nodes->length > 0 ) {
            foreach( $nodes as $node ) {
                $content .= $dom->saveHTML( $node );
            }
        }

        return $content;
    }
}