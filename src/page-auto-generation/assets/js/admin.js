/**
 * Auto Page Generator Admin JavaScript
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        const form = $('#apg-form');
        const createBtn = $('#apg-create-btn');
        const progressDiv = $('#apg-progress');
        const progressFill = $('#apg-progress-fill');
        const progressText = $('#apg-progress-text');
        const messagesDiv = $('#apg-messages');
        const numPagesInput = $('#apg-num-pages');
        
        // Validate number of pages input
        numPagesInput.on('input', function() {
            const val = parseInt($(this).val());
            if (val > apgData.max_pages) {
                $(this).val(apgData.max_pages);
            }
            if (val < 1) {
                $(this).val(1);
            }
        });
        
        // Handle form submission
        form.on('submit', function(e) {
            e.preventDefault();
            
            // Clear previous messages
            messagesDiv.empty();
            progressDiv.hide();
            
            // Validate form
            if (!validateForm()) {
                return;
            }
            
            // Disable button and show progress
            createBtn.prop('disabled', true).html('Creating Pages... <span class="apg-spinner"></span>');
            progressDiv.show();
            progressFill.css('width', '0%');
            progressText.text('Starting...');
            
            // Prepare form data
            const formData = new FormData(this);
            formData.append('action', 'apg_create_pages');
            formData.append('nonce', apgData.nonce);
            
            // Simulate progress
            let progress = 0;
            const progressInterval = setInterval(function() {
                if (progress < 90) {
                    progress += Math.random() * 10;
                    if (progress > 90) progress = 90;
                    updateProgress(progress, 'Processing...');
                }
            }, 500);
            
            // Submit via AJAX
            $.ajax({
                url: apgData.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    clearInterval(progressInterval);
                    
                    if (response.success) {
                        updateProgress(100, 'Complete!');
                        showMessage('success', 'Success', response.data.message, response.data.error_messages);
                        
                        // Reset form after success
                        setTimeout(function() {
                            form[0].reset();
                            progressDiv.fadeOut();
                        }, 3000);
                    } else {
                        updateProgress(0, 'Failed');
                        showMessage('error', 'Error', response.data.message);
                    }
                },
                error: function(xhr, status, error) {
                    clearInterval(progressInterval);
                    updateProgress(0, 'Failed');
                    showMessage('error', 'Error', 'An unexpected error occurred: ' + error);
                },
                complete: function() {
                    createBtn.prop('disabled', false).html('Create Pages');
                }
            });
        });
        
        /**
         * Validate form before submission
         */
        function validateForm() {
            const numPages = parseInt(numPagesInput.val());
            const parentPage = $('#apg-parent-page').val();
            const csvFile = $('#apg-csv-file')[0].files[0];
            
            // Validate number of pages
            if (!numPages || numPages < 1 || numPages > apgData.max_pages) {
                showMessage('error', 'Validation Error', 'Please enter a valid number of pages (1-' + apgData.max_pages + ')');
                return false;
            }
            
            // Validate parent page
            if (!parentPage) {
                showMessage('error', 'Validation Error', 'Please select a parent page');
                return false;
            }
            
            // Validate CSV file
            if (!csvFile) {
                showMessage('error', 'Validation Error', 'Please upload a CSV file');
                return false;
            }
            
            // Check file extension
            const fileName = csvFile.name.toLowerCase();
            if (!fileName.endsWith('.csv')) {
                showMessage('error', 'Validation Error', 'Please upload a valid CSV file');
                return false;
            }
            
            // Check file size (max 5MB)
            if (csvFile.size > 5 * 1024 * 1024) {
                showMessage('error', 'Validation Error', 'CSV file size must be less than 5MB');
                return false;
            }
            
            return true;
        }
        
        /**
         * Update progress bar
         */
        function updateProgress(percent, text) {
            progressFill.css('width', percent + '%');
            progressText.text(text);
        }
        
        /**
         * Show message to user
         */
        function showMessage(type, title, message, errorList) {
            let html = '<div class="apg-message ' + type + '">';
            html += '<h3>' + title + '</h3>';
            html += '<p>' + message + '</p>';
            
            if (errorList && errorList.length > 0) {
                html += '<ul>';
                errorList.forEach(function(error) {
                    html += '<li>' + error + '</li>';
                });
                html += '</ul>';
            }
            
            html += '</div>';
            
            messagesDiv.html(html);
            
            // Scroll to message
            $('html, body').animate({
                scrollTop: messagesDiv.offset().top - 100
            }, 500);
        }
    });
    
})(jQuery);