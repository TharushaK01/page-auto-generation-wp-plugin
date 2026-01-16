<?php
/**
 * Processor class for Auto Page Generator
 */

if (!defined('ABSPATH')) {
    exit;
}

class APG_Processor {
    
    /**
     * Process CSV file and create pages
     */
    public function process_csv($csv_file, $parent_id, $max_pages) {
        // Read CSV file
        $csv_data = $this->read_csv($csv_file);
        
        if (empty($csv_data)) {
            return array(
                'success' => false,
                'message' => __('CSV file is empty or invalid', 'auto-page-generator')
            );
        }
        
        // Limit to max pages
        $csv_data = array_slice($csv_data, 0, $max_pages);
        
        // Get parent page structure
        $parent_page = get_post($parent_id);
        if (!$parent_page) {
            return array(
                'success' => false,
                'message' => __('Parent page not found', 'auto-page-generator')
            );
        }
        
        // Create pages
        $created_pages = array();
        $errors = array();
        
        foreach ($csv_data as $index => $row) {
            $result = $this->create_page($row, $parent_page);
            
            if ($result['success']) {
                $created_pages[] = $result['page_id'];
            } else {
                $errors[] = sprintf(
                    __('Row %d: %s', 'auto-page-generator'),
                    $index + 1,
                    $result['message']
                );
            }
        }
        
        $success_count = count($created_pages);
        $error_count = count($errors);
        
        return array(
            'success' => true,
            'created' => $success_count,
            'errors' => $error_count,
            'error_messages' => $errors,
            'message' => sprintf(
                __('Successfully created %d pages. %d errors occurred.', 'auto-page-generator'),
                $success_count,
                $error_count
            )
        );
    }
    
    /**
     * Read and parse CSV file
     */
    private function read_csv($file) {
        $data = array();
        
        if (($handle = fopen($file, 'r')) !== false) {
            // Get headers
            $headers = fgetcsv($handle);
            
            if (!$headers) {
                fclose($handle);
                return $data;
            }
            
            // Normalize headers (trim and lowercase)
            $headers = array_map(function($h) {
                return strtolower(trim($h));
            }, $headers);
            
            // Read data rows
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) === count($headers)) {
                    $data[] = array_combine($headers, $row);
                }
            }
            
            fclose($handle);
        }
        
        return $data;
    }
    
    /**
     * Create a single page based on CSV row and parent structure
     */
    private function create_page($row, $parent_page) {
        // Validate required fields
        if (empty($row['title'])) {
            return array(
                'success' => false,
                'message' => __('Title is required', 'auto-page-generator')
            );
        }
        
        // Prepare page data based on parent structure
        $page_data = array(
            'post_title' => sanitize_text_field($row['title']),
            'post_content' => $parent_page->post_content, // Copy content from parent
            'post_status' => 'publish',
            'post_type' => 'page',
            'post_author' => get_current_user_id(),
            'post_parent' => $parent_page->ID,
            'page_template' => get_post_meta($parent_page->ID, '_wp_page_template', true) ?: ''
        );
        
        // Add excerpt/description if provided
        if (!empty($row['description'])) {
            $page_data['post_excerpt'] = sanitize_textarea_field($row['description']);
        }
        
        // Insert the page
        $page_id = wp_insert_post($page_data);
        
        if (is_wp_error($page_id)) {
            return array(
                'success' => false,
                'message' => $page_id->get_error_message()
            );
        }
        
        // Copy meta data from parent
        $this->copy_page_meta($parent_page->ID, $page_id);
        
        // Add custom meta from CSV
        if (!empty($row['meta_keywords'])) {
            update_post_meta($page_id, '_apg_meta_keywords', sanitize_text_field($row['meta_keywords']));
        }
        
        if (!empty($row['meta_description'])) {
            update_post_meta($page_id, '_apg_meta_description', sanitize_text_field($row['meta_description']));
        }
        
        return array(
            'success' => true,
            'page_id' => $page_id
        );
    }
    
    /**
     * Copy meta data from parent to child page
     */
    private function copy_page_meta($parent_id, $child_id) {
        $meta_keys_to_copy = array(
            '_wp_page_template',
            // Add other meta keys you want to copy
        );
        
        foreach ($meta_keys_to_copy as $meta_key) {
            $meta_value = get_post_meta($parent_id, $meta_key, true);
            if ($meta_value) {
                update_post_meta($child_id, $meta_key, $meta_value);
            }
        }
    }
}