<?php
class ABA_Processor {

    public function process_post( $campaign_id, $data ) {
        $content = $data['content'];

        // 1. Keyword Filtering
        if ( $this->should_skip( $campaign_id, $content ) ) return;

        // 2. Search & Replace (Clean up before AI)
        $content = $this->apply_search_replace( $campaign_id, $content );

        // 3. AI Rewrite
        if ( get_post_meta( $campaign_id, 'enable_ai', true ) ) {
            $content = $this->call_gemini( $campaign_id, $content );
        }

        // 4. Insert Post
        $post_id = wp_insert_post( array(
            'post_title' => wp_strip_all_tags( $data['title'] ),
            'post_content' => $content,
            'post_status' => 'publish',
            'post_author' => get_current_user_id()
        ));

        if ( $post_id ) {
            add_post_meta( $post_id, 'aba_guid', $data['guid'] );
            add_post_meta( $post_id, 'aba_campaign_id', $campaign_id );
        }
    }

    private function should_skip( $campaign_id, $content ) {
        $min_words = get_post_meta( $campaign_id, 'min_words', true );
        
        // Length Check
        if ( $min_words && str_word_count( strip_tags($content) ) < intval($min_words) ) return true;

        // Banned Words
        $banned = get_post_meta( $campaign_id, 'banned_keywords', true );
        if ( $banned ) {
            $words = explode( ',', $banned );
            foreach ( $words as $word ) {
                if ( mb_stripos( $content, trim($word) ) !== false ) return true;
            }
        }

        // Required Words
        $required = get_post_meta( $campaign_id, 'required_keywords', true );
        if ( $required ) {
            $words = explode( ',', $required );
            $found = false;
            foreach ( $words as $word ) {
                if ( mb_stripos( $content, trim($word) ) !== false ) {
                    $found = true;
                    break;
                }
            }
            if ( !$found ) return true;
        }

        return false;
    }

    private function apply_search_replace( $campaign_id, $content ) {
        $raw = get_post_meta( $campaign_id, 'search_replace', true );
        if ( empty($raw) ) return $content;

        $lines = explode( "\n", $raw );
        foreach ( $lines as $line ) {
            $parts = explode( '|', $line );
            if ( count($parts) === 2 ) {
                $content = str_ireplace( trim($parts[0]), trim($parts[1]), $content );
            }
        }
        return $content;
    }

    private function call_gemini( $campaign_id, $content ) {
        $api_key = get_option( 'aba_gemini_api_key' );
        if ( !$api_key ) return $content;

        $prompt = get_post_meta( $campaign_id, 'ai_prompt', true );
        $final_prompt = $prompt . "\n\n" . strip_tags($content);

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $api_key;
        $body = [ 'contents' => [ [ 'parts' => [ [ 'text' => $final_prompt ] ] ] ] ];

        $response = wp_remote_post( $url, [
            'body' => json_encode($body),
            'headers' => [ 'Content-Type' => 'application/json' ],
            'timeout' => 30
        ]);

        if ( is_wp_error($response) ) return $content;
        
        $json = json_decode( wp_remote_retrieve_body($response), true );
        return $json['candidates'][0]['content']['parts'][0]['text'] ?? $content;
    }
}