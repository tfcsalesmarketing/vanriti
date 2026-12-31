<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['general', 'store_name', 'VANRITI', 'Store Name', 'text'],
            ['general', 'store_tagline', 'Natural Beauty & Wellness', 'Tagline', 'text'],

            ['general', 'support_email', 'support@vanriti.com', 'Customer Support Email', 'email'],
            ['general', 'store_email', 'hello@vanriti.com', 'Store Email', 'email'],
            ['general', 'store_phone', '+91 98765 43210', 'Phone', 'text'],
            ['general', 'whatsapp_number', '+91 98765 43210', 'WhatsApp Number', 'text'],
            ['general', 'store_address', 'VANRITI House, MG Road, Bengaluru, Karnataka 560001', 'Business Address', 'textarea'],
            ['general', 'gst_number', 'GSTINXXXXXXX', 'GST Number', 'text'],

            ['general', 'facebook_url', '', 'Facebook', 'url'],
            ['general', 'instagram_url', '', 'Instagram', 'url'],
            ['general', 'twitter_url', '', 'Twitter / X', 'url'],
            ['general', 'youtube_url', '', 'YouTube', 'url'],
            ['general', 'linkedin_url', '', 'LinkedIn', 'url'],

            ['shipping', 'shipping_charge', '49', 'Standard Shipping Charge', 'number'],
            ['shipping', 'free_shipping_threshold', '499', 'Free Shipping Above', 'number'],
            ['shipping', 'cod_available', '1', 'Allow Cash on Delivery', 'boolean'],
            ['shipping', 'estimated_days', '3-7', 'Estimated Delivery (days)', 'text'],
            ['shipping', 'allow_pincode_check', '1', 'Enable Pincode Check', 'boolean'],

            ['tax', 'tax_type', 'inclusive', 'GST Display (inclusive/exclusive)', 'select'],
            ['tax', 'default_gst_rate', '18', 'Default GST Rate %', 'number'],
            ['tax', 'business_state', 'Haryana', 'Business State (GST)', 'text'],

            ['orders', 'min_order_amount', '1', 'Minimum Order Amount', 'number'],
            ['orders', 'auto_confirm_orders', '1', 'Auto-confirm COD orders', 'boolean'],

            ['returns', 'return_window_days', '7', 'Return Window (days)', 'number'],
            ['returns', 'return_policy', 'Items can be returned within 7 days of delivery, provided they are unused and in original packaging.', 'Return Policy', 'textarea'],

            ['payment', 'cod_enabled', '1', 'Cash on Delivery Enabled', 'boolean'],
            ['payment', 'online_payment_enabled', '1', 'Online Payment Enabled', 'boolean'],
            ['payment', 'prepaid_discount_enabled', '1', 'Prepaid / UPI Discount Enabled', 'boolean'],
            ['payment', 'prepaid_discount_percentage', '2', 'Prepaid Discount Percentage (%)', 'number'],
            ['payment', 'razorpay_enabled', '0', 'Razorpay Enabled', 'boolean'],
            ['payment', 'razorpay_key_id', '', 'Razorpay Key ID', 'text'],
            ['payment', 'razorpay_key_secret', '', 'Razorpay Key Secret', 'password'],
            ['payment', 'razorpay_webhook_secret', '', 'Razorpay Webhook Secret', 'password'],

            ['seo', 'meta_title', 'VANRITI - Natural Beauty & Wellness Products', 'Default Meta Title', 'text'],
            ['seo', 'meta_description', 'Discover premium natural beauty, personal care, herbal and wellness products crafted with care.', 'Default Meta Description', 'text'],
            ['seo', 'meta_keywords', 'vanriti, natural beauty, ayurvedic, herbal wellness, skincare, haircare', 'Default Meta Keywords', 'text'],
            ['seo', 'meta_pixel_id', '', 'Meta Pixel ID', 'text'],
            ['seo', 'meta_capi_access_token', '', 'Meta CAPI Access Token', 'password'],
            ['seo', 'meta_test_event_code', '', 'Meta CAPI Test Event Code (empty in production)', 'text'],

            ['ekart', 'ekart_enabled', '0', 'Enable Ekart Logistics', 'boolean'],
            ['ekart', 'ekart_base_url', 'https://app.elite.ekartlogistics.in', 'Ekart API Base URL', 'text'],
            ['ekart', 'ekart_client_id', '', 'Ekart Client ID', 'text'],
            ['ekart', 'ekart_username', '', 'Ekart API Username', 'text'],
            ['ekart', 'ekart_password', '', 'Ekart API Password', 'password'],
            ['ekart', 'ekart_pickup_alias', '', 'Pickup Location Alias (from Ekart)', 'text'],
            ['ekart', 'ekart_return_alias', '', 'Return/RTO Location Alias (optional)', 'text'],
            ['ekart', 'ekart_service_mode', 'SURFACE', 'Default Shipping Service', 'select'],
            ['ekart', 'ekart_seller_name', '', 'Seller / Brand Name', 'text'],
            ['ekart', 'ekart_seller_gstin', '', 'Seller GSTIN (optional)', 'text'],
            ['ekart', 'ekart_seller_address', '', 'Seller Full Address', 'textarea'],
            ['ekart', 'ekart_hsn_code', '3304', 'Default HSN Code', 'text'],
            ['ekart', 'ekart_category_of_goods', 'Ayurvedic Skincare & Haircare', 'Category of Goods', 'text'],
            ['ekart', 'ekart_auto_push', '0', 'Auto-Push Orders to Ekart', 'boolean'],
            ['ekart', 'ekart_webhook_enabled', '0', 'Enable Ekart Webhook Sync', 'boolean'],
            ['ekart', 'ekart_webhook_secret', '', 'Ekart Webhook Secret / Token', 'password'],
            ['ekart', 'ekart_default_weight_grams', '500', 'Fallback Weight (grams)', 'number'],
            ['ekart', 'ekart_pkg_upto_500_length', '12', 'Package Up to 500gm - Length (cm)', 'number'],
            ['ekart', 'ekart_pkg_upto_500_width', '10', 'Package Up to 500gm - Width (cm)', 'number'],
            ['ekart', 'ekart_pkg_upto_500_height', '5', 'Package Up to 500gm - Height (cm)', 'number'],
            ['ekart', 'ekart_pkg_above_500_length', '20', 'Package Above 500gm - Length (cm)', 'number'],
            ['ekart', 'ekart_pkg_above_500_width', '15', 'Package Above 500gm - Width (cm)', 'number'],
            ['ekart', 'ekart_pkg_above_500_height', '10', 'Package Above 500gm - Height (cm)', 'number'],

            ['fast_checkout', 'fast_checkout_enabled', '0', 'Enable Shiprocket Fast Checkout', 'boolean'],
            ['fast_checkout', 'fast_checkout_environment', 'production', 'API Environment', 'select'],
            ['fast_checkout', 'fast_checkout_api_key', '', 'Shiprocket Checkout API Key', 'text'],
            ['fast_checkout', 'fast_checkout_api_secret', '', 'Shiprocket Checkout API Secret', 'password'],
            ['fast_checkout', 'fast_checkout_webhook_secret', '', 'Webhook Signing Secret (Optional Override)', 'password'],
            ['fast_checkout', 'fast_checkout_catalog_sync_enabled', '1', 'Auto-Push Product & Collection Catalog Updates', 'boolean'],
            ['fast_checkout', 'fast_checkout_sync_to_ekart', '1', 'Auto-Dispatch Paid/Confirmed Orders to Ekart', 'boolean'],

            ['storefront', 'announce_bar_enabled', '1', 'Enable Header Announcement Bar', 'boolean'],
            ['storefront', 'announce_marquee_enabled', '1', 'Enable Scrolling Marquee', 'boolean'],
            ['storefront', 'announce_marquee_speed', '28', 'Marquee Scroll Duration (seconds)', 'number'],
            ['storefront', 'announce_marquee_pause_on_hover', '1', 'Pause Marquee on Hover', 'boolean'],
            ['storefront', 'announce_bar_items', json_encode([
                ['badge' => '', 'text' => 'Free shipping above {free_shipping_threshold}', 'url' => '', 'active' => true],
                ['badge' => 'WELCOME10', 'text' => 'for 10% off your first order', 'url' => '', 'active' => true],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'Announcement Marquee Tags (JSON)', 'textarea'],
        ];

        foreach ($settings as [$group, $key, $value, $label, $type]) {
            Setting::updateOrCreate(['key' => $key], [
                'group' => $group,
                'value' => $value,
                'label' => $label,
                'type' => $type,
            ]);
        }
    }
}
