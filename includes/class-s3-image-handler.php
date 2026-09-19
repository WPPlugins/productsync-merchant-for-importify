<?php
/**
 * S3 Image Handler for Importify Merchant Plugin
 * 
 * Creates WordPress attachment records for S3 external images without downloading
 * This allows:
 * - Images to display correctly in WooCommerce admin
 * - Merchants can edit products without losing images
 * - Images are served directly from S3/CDN (content.importify.co.za)
 * - No actual files stored on merchant's server
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_S3_Image_Handler {
    
    /**
     * CDN base URL for Importify S3 images
     */
    const CDN_BASE_URL = 'https://content.importify.co.za';
    
    /**
     * Create attachment for an external S3 image (no download)
     * 
     * @param string $image_url The S3 image URL
     * @param int $parent_post_id The product ID to attach to
     * @param string $title Optional image title
     * @param string $alt Optional alt text
     * @return int|false Attachment ID or false on failure
     */
    public static function create_external_attachment($image_url, $parent_post_id = 0, $title = '', $alt = '') {
        if (empty($image_url)) {
            error_log('[S3_IMAGE_HANDLER] Empty image URL provided');
            return false;
        }
        
        // Validate it's an external URL (not local)
        if (!filter_var($image_url, FILTER_VALIDATE_URL)) {
            error_log('[S3_IMAGE_HANDLER] Invalid URL: ' . $image_url);
            return false;
        }
        
        error_log('[S3_IMAGE_HANDLER] Creating external attachment for: ' . $image_url);
        
        // Check if we already have an attachment for this URL
        $existing_id = self::get_attachment_by_url($image_url);
        if ($existing_id) {
            error_log('[S3_IMAGE_HANDLER] Found existing attachment ID: ' . $existing_id);
            return $existing_id;
        }
        
        // Extract filename from URL
        $url_parts = parse_url($image_url);
        $path = isset($url_parts['path']) ? $url_parts['path'] : '';
        $filename = basename($path);
        
        // Generate title from filename if not provided
        if (empty($title)) {
            $title = pathinfo($filename, PATHINFO_FILENAME);
            $title = str_replace(['-', '_'], ' ', $title);
            $title = ucwords($title);
        }
        
        // Determine mime type from extension
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mime_types = [
            'webp' => 'image/webp',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
        ];
        $mime_type = isset($mime_types[$extension]) ? $mime_types[$extension] : 'image/jpeg';
        
        // Create attachment post
        $attachment_data = [
            'post_title' => $title,
            'post_content' => '',
            'post_status' => 'inherit',
            'post_mime_type' => $mime_type,
            'post_parent' => $parent_post_id,
            'guid' => $image_url,
        ];
        
        $attachment_id = wp_insert_attachment($attachment_data, false, $parent_post_id);
        
        if (is_wp_error($attachment_id)) {
            error_log('[S3_IMAGE_HANDLER] Failed to create attachment: ' . $attachment_id->get_error_message());
            return false;
        }
        
        // Store the external URL as attachment meta
        update_post_meta($attachment_id, '_importify_external_url', $image_url);
        update_post_meta($attachment_id, '_importify_s3_image', '1');
        update_post_meta($attachment_id, '_wp_attached_file', $image_url);
        
        // Set alt text if provided
        if (!empty($alt)) {
            update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt);
        }
        
        // Generate attachment metadata for display purposes
        // This allows WooCommerce admin to display the image correctly
        $metadata = self::generate_external_metadata($image_url, $attachment_id);
        wp_update_attachment_metadata($attachment_id, $metadata);
        
        error_log('[S3_IMAGE_HANDLER] Created attachment ID: ' . $attachment_id . ' for URL: ' . $image_url);
        
        return $attachment_id;
    }
    
    /**
     * Generate metadata for external image
     * This metadata allows WordPress/WooCommerce to display the image
     * 
     * @param string $image_url The external image URL
     * @param int $attachment_id The attachment ID
     * @return array Attachment metadata
     */
    private static function generate_external_metadata($image_url, $attachment_id) {
        // Get image dimensions via HTTP HEAD request or assume reasonable defaults
        $dimensions = self::get_remote_image_dimensions($image_url);
        
        $metadata = [
            'width' => $dimensions['width'],
            'height' => $dimensions['height'],
            'file' => $image_url,
            'filesize' => 0,  // Unknown for external images
            'sizes' => [],
            'image_meta' => [
                'aperture' => '0',
                'credit' => '',
                'camera' => '',
                'caption' => '',
                'created_timestamp' => '0',
                'copyright' => '',
                'focal_length' => '0',
                'iso' => '0',
                'shutter_speed' => '0',
                'title' => '',
                'orientation' => '0',
                'keywords' => [],
            ],
        ];
        
        // Generate size URLs based on S3 naming convention
        // S3 stores: thumb_0.webp, medium_0.webp, full_0.webp
        $base_url = dirname($image_url);
        $filename = basename($image_url);
        
        // Check if this follows the S3 naming pattern
        if (preg_match('/^(full|medium|thumb)_(\d+)\.(webp|jpg|png)$/i', $filename, $matches)) {
            $index = $matches[2];
            $ext = $matches[3];
            
            // Add standard WordPress sizes using the S3 variants
            $metadata['sizes'] = [
                'thumbnail' => [
                    'file' => "thumb_{$index}.{$ext}",
                    'width' => 300,
                    'height' => 300,
                    'mime-type' => 'image/webp',
                    'filesize' => 0,
                    'url' => "{$base_url}/thumb_{$index}.{$ext}",
                ],
                'medium' => [
                    'file' => "medium_{$index}.{$ext}",
                    'width' => 800,
                    'height' => 800,
                    'mime-type' => 'image/webp',
                    'filesize' => 0,
                    'url' => "{$base_url}/medium_{$index}.{$ext}",
                ],
                'large' => [
                    'file' => "full_{$index}.{$ext}",
                    'width' => 1500,
                    'height' => 1500,
                    'mime-type' => 'image/webp',
                    'filesize' => 0,
                    'url' => "{$base_url}/full_{$index}.{$ext}",
                ],
                'woocommerce_thumbnail' => [
                    'file' => "thumb_{$index}.{$ext}",
                    'width' => 300,
                    'height' => 300,
                    'mime-type' => 'image/webp',
                    'filesize' => 0,
                    'url' => "{$base_url}/thumb_{$index}.{$ext}",
                ],
                'woocommerce_single' => [
                    'file' => "full_{$index}.{$ext}",
                    'width' => 1500,
                    'height' => 1500,
                    'mime-type' => 'image/webp',
                    'filesize' => 0,
                    'url' => "{$base_url}/full_{$index}.{$ext}",
                ],
                'woocommerce_gallery_thumbnail' => [
                    'file' => "thumb_{$index}.{$ext}",
                    'width' => 100,
                    'height' => 100,
                    'mime-type' => 'image/webp',
                    'filesize' => 0,
                    'url' => "{$base_url}/thumb_{$index}.{$ext}",
                ],
            ];
        }
        
        return $metadata;
    }
    
    /**
     * Get dimensions of remote image
     * Attempts HEAD request first, falls back to defaults
     * 
     * @param string $image_url The image URL
     * @return array ['width' => int, 'height' => int]
     */
    private static function get_remote_image_dimensions($image_url) {
        // Default dimensions for S3 images
        $default_dimensions = ['width' => 1500, 'height' => 1500];
        
        // Check if this is a known S3 size pattern
        $filename = basename($image_url);
        if (strpos($filename, 'thumb_') === 0) {
            return ['width' => 300, 'height' => 300];
        } elseif (strpos($filename, 'medium_') === 0) {
            return ['width' => 800, 'height' => 800];
        } elseif (strpos($filename, 'full_') === 0) {
            return ['width' => 1500, 'height' => 1500];
        }
        
        // Try to get actual dimensions (with short timeout)
        // This is optional - if it fails, we use defaults
        $response = wp_remote_head($image_url, [
            'timeout' => 3,
            'redirection' => 2,
        ]);
        
        if (!is_wp_error($response)) {
            $content_length = wp_remote_retrieve_header($response, 'content-length');
            // Could potentially parse more headers here
        }
        
        return $default_dimensions;
    }
    
    /**
     * Find existing attachment by external URL
     * 
     * @param string $url The external URL to search for
     * @return int|false Attachment ID or false if not found
     */
    public static function get_attachment_by_url($url) {
        global $wpdb;
        
        // First check by GUID (most reliable)
        $attachment_id = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM $wpdb->posts WHERE guid = %s AND post_type = 'attachment'",
            $url
        ));
        
        if ($attachment_id) {
            return (int) $attachment_id;
        }
        
        // Also check by meta (fallback)
        $attachment_id = $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_importify_external_url' AND meta_value = %s",
            $url
        ));
        
        return $attachment_id ? (int) $attachment_id : false;
    }
    
    /**
     * Process product images and create attachments
     * Returns attachment IDs in WooCommerce format
     * 
     * @param array $images Array of image URLs or image objects with 'src'
     * @param int $product_id The product ID
     * @param string $product_name Product name for alt text
     * @return array Array of image data for WooCommerce ['id' => attachment_id]
     */
    public static function process_product_images($images, $product_id = 0, $product_name = '') {
        $processed_images = [];
        
        if (empty($images) || !is_array($images)) {
            return $processed_images;
        }
        
        error_log('[S3_IMAGE_HANDLER] Processing ' . count($images) . ' images for product ' . $product_id);
        
        foreach ($images as $index => $image) {
            // Extract URL from various formats
            $image_url = '';
            if (is_string($image)) {
                $image_url = $image;
            } elseif (is_array($image) && isset($image['src'])) {
                $image_url = $image['src'];
            } elseif (is_array($image) && isset($image['url'])) {
                $image_url = $image['url'];
            } elseif (is_array($image) && isset($image['full'])) {
                $image_url = $image['full'];
            }
            
            if (empty($image_url)) {
                continue;
            }
            
            // Check if this is an Importify S3 URL
            if (self::is_importify_s3_url($image_url)) {
                // Create external attachment
                $alt_text = !empty($product_name) ? $product_name . ' - Image ' . ($index + 1) : '';
                $attachment_id = self::create_external_attachment($image_url, $product_id, '', $alt_text);
                
                if ($attachment_id) {
                    $processed_images[] = [
                        'id' => $attachment_id,
                        'position' => $index,
                    ];
                }
            } else {
                // For non-S3 URLs, pass through for WooCommerce to handle
                // WooCommerce REST API can download external images
                $processed_images[] = [
                    'src' => $image_url,
                    'position' => $index,
                ];
            }
        }
        
        error_log('[S3_IMAGE_HANDLER] Processed ' . count($processed_images) . ' images');
        
        return $processed_images;
    }
    
    /**
     * Process variant image and create attachment if needed
     * 
     * @param array $variant Variant data with 'image' or 's3_image'
     * @param int $product_id Parent product ID
     * @return array Variant data with 'image' as attachment data
     */
    public static function process_variant_image($variant, $product_id = 0) {
        // Check for S3 image URL in various fields
        $image_url = '';
        
        if (!empty($variant['s3_image'])) {
            $image_url = $variant['s3_image'];
        } elseif (!empty($variant['image'])) {
            // Could be string URL or array with 'src'
            $image_url = is_string($variant['image']) ? $variant['image'] : ($variant['image']['src'] ?? '');
        }
        
        if (empty($image_url)) {
            return $variant;
        }
        
        // If it's an S3 URL, create attachment
        if (self::is_importify_s3_url($image_url)) {
            $variant_sku = $variant['sku'] ?? 'variant';
            $attachment_id = self::create_external_attachment($image_url, $product_id, $variant_sku . ' Image');
            
            if ($attachment_id) {
                $variant['image'] = ['id' => $attachment_id];
                error_log('[S3_IMAGE_HANDLER] Created variant image attachment: ' . $attachment_id);
            }
        }
        
        return $variant;
    }
    
    /**
     * Check if URL is an Importify S3/CDN URL
     * 
     * @param string $url The URL to check
     * @return bool True if it's an Importify S3 URL
     */
    public static function is_importify_s3_url($url) {
        if (empty($url)) {
            return false;
        }
        
        // Check for Importify CDN domain
        if (strpos($url, 'content.importify.co.za') !== false) {
            return true;
        }
        
        // Check for direct S3 bucket URL
        if (strpos($url, 'importify.s3') !== false) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Hook into WordPress to serve external images correctly
     * This filter modifies attachment URLs to return the S3 URL
     */
    public static function init_hooks() {
        // Filter attachment URL to return external URL for S3 images
        add_filter('wp_get_attachment_url', [__CLASS__, 'filter_attachment_url'], 10, 2);
        
        // Filter attachment image src for external images
        add_filter('wp_get_attachment_image_src', [__CLASS__, 'filter_attachment_image_src'], 10, 4);
        
        // Handle srcset generation for external images
        add_filter('wp_calculate_image_srcset', [__CLASS__, 'filter_image_srcset'], 10, 5);
        
        // Handle intermediate image sizes
        add_filter('image_downsize', [__CLASS__, 'filter_image_downsize'], 10, 3);
    }
    
    /**
     * Filter attachment URL to return S3 URL for Importify images
     */
    public static function filter_attachment_url($url, $attachment_id) {
        $external_url = get_post_meta($attachment_id, '_importify_external_url', true);
        if ($external_url) {
            return $external_url;
        }
        return $url;
    }
    
    /**
     * Filter attachment image src for external images
     */
    public static function filter_attachment_image_src($image, $attachment_id, $size, $icon) {
        $is_s3 = get_post_meta($attachment_id, '_importify_s3_image', true);
        if (!$is_s3) {
            return $image;
        }
        
        $external_url = get_post_meta($attachment_id, '_importify_external_url', true);
        if (!$external_url) {
            return $image;
        }
        
        // Get metadata for sizes
        $metadata = wp_get_attachment_metadata($attachment_id);
        
        // Determine URL based on requested size
        $base_url = dirname($external_url);
        $filename = basename($external_url);
        
        if (preg_match('/^(full|medium|thumb)_(\d+)\.(webp|jpg|png)$/i', $filename, $matches)) {
            $index = $matches[2];
            $ext = $matches[3];
            
            // Map WordPress sizes to S3 sizes
            $size_mapping = [
                'thumbnail' => 'thumb',
                'medium' => 'medium',
                'medium_large' => 'medium',
                'large' => 'full',
                'full' => 'full',
                'woocommerce_thumbnail' => 'thumb',
                'woocommerce_single' => 'full',
                'woocommerce_gallery_thumbnail' => 'thumb',
            ];
            
            $s3_size = 'full';
            if (is_string($size) && isset($size_mapping[$size])) {
                $s3_size = $size_mapping[$size];
            }
            
            $size_url = "{$base_url}/{$s3_size}_{$index}.{$ext}";
            
            // Determine dimensions based on size
            $dimensions = [
                'thumb' => [300, 300],
                'medium' => [800, 800],
                'full' => [1500, 1500],
            ];
            
            $dim = $dimensions[$s3_size] ?? [1500, 1500];
            
            return [$size_url, $dim[0], $dim[1], ($size !== 'full')];
        }
        
        // Fallback to original URL
        return [$external_url, 1500, 1500, false];
    }
    
    /**
     * Filter image srcset for responsive images
     */
    public static function filter_image_srcset($sources, $size_array, $image_src, $image_meta, $attachment_id) {
        $is_s3 = get_post_meta($attachment_id, '_importify_s3_image', true);
        if (!$is_s3) {
            return $sources;
        }
        
        $external_url = get_post_meta($attachment_id, '_importify_external_url', true);
        if (!$external_url) {
            return $sources;
        }
        
        // Get base URL and pattern
        $base_url = dirname($external_url);
        $filename = basename($external_url);
        
        if (preg_match('/^(full|medium|thumb)_(\d+)\.(webp|jpg|png)$/i', $filename, $matches)) {
            $index = $matches[2];
            $ext = $matches[3];
            
            // Generate srcset with S3 sizes
            $new_sources = [];
            $new_sources[300] = [
                'url' => "{$base_url}/thumb_{$index}.{$ext}",
                'descriptor' => 'w',
                'value' => 300,
            ];
            $new_sources[800] = [
                'url' => "{$base_url}/medium_{$index}.{$ext}",
                'descriptor' => 'w',
                'value' => 800,
            ];
            $new_sources[1500] = [
                'url' => "{$base_url}/full_{$index}.{$ext}",
                'descriptor' => 'w',
                'value' => 1500,
            ];
            
            return $new_sources;
        }
        
        return $sources;
    }
    
    /**
     * Filter image downsize for intermediate sizes
     */
    public static function filter_image_downsize($out, $attachment_id, $size) {
        $is_s3 = get_post_meta($attachment_id, '_importify_s3_image', true);
        if (!$is_s3) {
            return $out;
        }
        
        // Let filter_attachment_image_src handle it
        return self::filter_attachment_image_src(false, $attachment_id, $size, false);
    }
    
    /**
     * Set product images using attachment IDs
     * This is called after product is created to set thumbnails and gallery
     * 
     * @param int $product_id WooCommerce product ID
     * @param array $attachment_ids Array of attachment IDs
     * @return bool Success
     */
    public static function set_product_images($product_id, $attachment_ids) {
        if (empty($attachment_ids) || empty($product_id)) {
            return false;
        }
        
        // First attachment is the featured image
        $featured_id = $attachment_ids[0];
        set_post_thumbnail($product_id, $featured_id);
        error_log('[S3_IMAGE_HANDLER] Set featured image: ' . $featured_id . ' for product: ' . $product_id);
        
        // Remaining attachments are gallery images
        if (count($attachment_ids) > 1) {
            $gallery_ids = array_slice($attachment_ids, 1);
            update_post_meta($product_id, '_product_image_gallery', implode(',', $gallery_ids));
            error_log('[S3_IMAGE_HANDLER] Set gallery images: ' . implode(',', $gallery_ids));
        }
        
        return true;
    }
    
    /**
     * Set variation image
     * 
     * @param int $variation_id Variation ID
     * @param int $attachment_id Attachment ID
     * @return bool Success
     */
    public static function set_variation_image($variation_id, $attachment_id) {
        if (empty($variation_id) || empty($attachment_id)) {
            return false;
        }
        
        set_post_thumbnail($variation_id, $attachment_id);
        error_log('[S3_IMAGE_HANDLER] Set variation image: ' . $attachment_id . ' for variation: ' . $variation_id);
        
        return true;
    }
}

// Initialize hooks
Importify_S3_Image_Handler::init_hooks();
