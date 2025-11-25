jQuery(document).ready(function($) {
    
    // 1. Intercept "Add New Campaign" Button
    const addNewBtn = $('.page-title-action[href$="post_type=ai_campaign"]');
    
    if (addNewBtn.length > 0) {
        addNewBtn.on('click', function(e) {
            e.preventDefault();
            showCampaignTypeModal();
        });
    }

    function showCampaignTypeModal() {
        // Prevent duplicates
        if ($('.aba-modal-overlay').length > 0) return;

        const modalHtml = `
            <div class="aba-modal-overlay">
                <div class="aba-modal-content">
                    <div class="aba-modal-header">
                        <h2>Select Campaign Type</h2>
                        <button type="button" class="aba-close-modal button-link"><span class="dashicons dashicons-no-alt"></span></button>
                    </div>
                    <div class="aba-modal-body">
                        <button class="aba-campaign-btn" data-type="rss">
                            <span class="dashicons dashicons-rss aba-campaign-icon"></span>
                            <span class="aba-campaign-title">RSS Feed to Post</span>
                        </button>
                        <button class="aba-campaign-btn" data-type="youtube" disabled>
                            <span class="dashicons dashicons-video-alt3 aba-campaign-icon"></span>
                            <span class="aba-campaign-title">YouTube to Blog (Pro)</span>
                        </button>
                        <button class="aba-campaign-btn" data-type="keywords" disabled>
                            <span class="dashicons dashicons-edit aba-campaign-icon"></span>
                            <span class="aba-campaign-title">Keyword to Article (Pro)</span>
                        </button>
                        <button class="aba-campaign-btn" data-type="trends" disabled>
                            <span class="dashicons dashicons-chart-line aba-campaign-icon"></span>
                            <span class="aba-campaign-title">Google Trends (Pro)</span>
                        </button>
                    </div>
                </div>
            </div>
        `;

        $('body').append(modalHtml);

        // Close Logic
        $('.aba-close-modal, .aba-modal-overlay').on('click', function(e) {
            if (e.target === this || $(this).hasClass('aba-close-modal') || $(this).parent().hasClass('aba-close-modal')) {
                $('.aba-modal-overlay').remove();
            }
        });

        // Redirect Logic
        $('.aba-campaign-btn').on('click', function() {
            const type = $(this).data('type');
            if (type) {
                window.location.href = 'post-new.php?post_type=ai_campaign&type=' + type;
            }
        });
    }

    // 2. Simple Conditional Logic for CSS Selector field inside the editor
    const extractionMethod = $('select[name="extraction_method"]');
    const selectorRow = $('.aba-selector-row'); // You need to add this class in PHP

    function toggleSelector() {
        if (extractionMethod.val() === 'selector') {
            selectorRow.show();
        } else {
            selectorRow.hide();
        }
    }

    if (extractionMethod.length) {
        extractionMethod.on('change', toggleSelector);
        toggleSelector(); // Run on load
    }
});