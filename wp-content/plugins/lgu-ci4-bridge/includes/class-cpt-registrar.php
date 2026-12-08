<?php

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Conditionally registers the 5 Philippine LGU Custom Post Types and their taxonomies.
 */
class LGU_Bridge_CPT_Registrar
{
    public static function init(): void
    {
        add_action('init', [self::class, 'register_all'], 5);
    }

    /**
     * Canonical CPT definitions and their taxonomies.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'lgu_ordinance' => [
                'label'      => 'Ordinances',
                'singular'   => 'Ordinance',
                'slug'       => 'ordinances',
                'menu_icon'  => 'dashicons-media-document',
                'taxonomies' => [
                    'ordinance_category' => ['label' => 'Ordinance Categories', 'hierarchical' => true],
                    'ordinance_year'     => ['label' => 'Ordinance Years', 'hierarchical' => true],
                    'ordinance_tag'      => ['label' => 'Ordinance Tags', 'hierarchical' => false],
                ],
            ],
            'lgu_resolution' => [
                'label'      => 'Resolutions',
                'singular'   => 'Resolution',
                'slug'       => 'resolutions',
                'menu_icon'  => 'dashicons-text-page',
                'taxonomies' => [
                    'resolution_category' => ['label' => 'Resolution Categories', 'hierarchical' => true],
                    'resolution_year'     => ['label' => 'Resolution Years', 'hierarchical' => true],
                    'resolution_tag'      => ['label' => 'Resolution Tags', 'hierarchical' => false],
                ],
            ],
            'lgu_bid_notice' => [
                'label'      => 'Bids & Awards',
                'singular'   => 'Bid Notice',
                'slug'       => 'bids-and-awards',
                'menu_icon'  => 'dashicons-megaphone',
                'taxonomies' => [
                    'procurement_mode' => ['label' => 'Procurement Modes', 'hierarchical' => true],
                    'bid_status'       => ['label' => 'Bid Statuses', 'hierarchical' => true],
                    'procurement_tag'  => ['label' => 'Procurement Tags', 'hierarchical' => false],
                ],
            ],
            'lgu_advisory' => [
                'label'      => 'Public Advisories',
                'singular'   => 'Advisory',
                'slug'       => 'advisories',
                'menu_icon'  => 'dashicons-warning',
                'taxonomies' => [
                    'advisory_category' => ['label' => 'Advisory Categories', 'hierarchical' => true],
                    'advisory_urgency'  => ['label' => 'Advisory Urgency', 'hierarchical' => true],
                ],
            ],
            'lgu_service' => [
                'label'      => "Citizen's Charter",
                'singular'   => 'Citizen Service',
                'slug'       => 'citizen-services',
                'menu_icon'  => 'dashicons-clipboard',
                'taxonomies' => [
                    'service_office'   => ['label' => 'Service Offices', 'hierarchical' => true],
                    'service_category' => ['label' => 'Service Categories', 'hierarchical' => true],
                ],
            ],
        ];
    }

    public static function register_all(): void
    {
        $disabled = (array) get_option('lgu_bridge_disabled_cpts', []);

        foreach (self::definitions() as $post_type => $cfg) {
            if (in_array($post_type, $disabled, true)) {
                continue;
            }

            register_post_type($post_type, [
                'labels' => [
                    'name'          => $cfg['label'],
                    'singular_name' => $cfg['singular'],
                ],
                'public'             => true,
                'has_archive'        => true,
                'show_in_rest'       => true,
                'menu_icon'          => $cfg['menu_icon'],
                'supports'           => ['title', 'editor', 'excerpt', 'thumbnail', 'custom-fields'],
                'rewrite'            => ['slug' => $cfg['slug'], 'with_front' => false],
            ]);

            foreach ($cfg['taxonomies'] as $tax_slug => $tax_cfg) {
                register_taxonomy($tax_slug, [$post_type], [
                    'label'             => $tax_cfg['label'],
                    'hierarchical'      => (bool) $tax_cfg['hierarchical'],
                    'public'            => true,
                    'show_in_rest'      => true,
                    'show_admin_column' => true,
                    'rewrite'           => ['slug' => $tax_slug],
                ]);
            }
        }
    }

    /**
     * Returns currently active LGU CPT slugs.
     *
     * @return list<string>
     */
    public static function get_active_cpts(): array
    {
        $disabled = (array) get_option('lgu_bridge_disabled_cpts', []);
        return array_values(array_diff(array_keys(self::definitions()), $disabled));
    }
}
