<?php

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Sanitizes incoming CI4 payloads and restricts post meta writes strictly
 * to `_lgu_*` keys and `_thumbnail_id`.
 */
class LGU_Bridge_Field_Sanitizer
{
    public static function sanitize_title(string $title): string
    {
        return sanitize_text_field(wp_strip_all_tags($title));
    }

    public static function sanitize_content(string $content): string
    {
        return wp_kses_post($content);
    }

    public static function sanitize_status(string $status): string
    {
        $allowed = ['publish', 'draft', 'pending', 'private'];
        $clean   = strtolower(sanitize_key($status));
        return in_array($clean, $allowed, true) ? $clean : 'publish';
    }

    /**
     * Assigns taxonomy terms using sanitize_title and optionally creates missing terms.
     *
     * @param array<string, mixed> $taxonomies
     */
    public static function apply_taxonomies(int $post_id, array $taxonomies, bool $allow_auto_terms = true): void
    {
        foreach ($taxonomies as $taxonomy => $terms) {
            $tax_slug = sanitize_key((string) $taxonomy);
            if (! taxonomy_exists($tax_slug)) {
                continue;
            }

            $term_ids = [];
            foreach ((array) $terms as $raw_term) {
                $name = sanitize_text_field((string) $raw_term);
                $slug = sanitize_title($name);
                if ($slug === '') {
                    continue;
                }

                $existing = get_term_by('slug', $slug, $tax_slug);
                if ($existing instanceof WP_Term) {
                    $term_ids[] = (int) $existing->term_id;
                } elseif ($allow_auto_terms) {
                    $inserted = wp_insert_term($name, $tax_slug, ['slug' => $slug]);
                    if (! is_wp_error($inserted) && isset($inserted['term_id'])) {
                        $term_ids[] = (int) $inserted['term_id'];
                    }
                }
            }

            wp_set_object_terms($post_id, $term_ids, $tax_slug, false);
        }
    }

    /**
     * Restricts meta writes strictly to `_lgu_*` keys and `_thumbnail_id`.
     *
     * @param array<string, mixed> $meta
     */
    public static function apply_meta(int $post_id, array $meta): void
    {
        foreach ($meta as $key => $value) {
            $key = (string) $key;
            if ($key !== '_thumbnail_id' && ! str_starts_with($key, '_lgu_')) {
                continue;
            }

            if ($key === '_thumbnail_id') {
                update_post_meta($post_id, '_thumbnail_id', absint($value));
                continue;
            }

            $clean_value = is_scalar($value)
                ? sanitize_text_field((string) $value)
                : wp_json_encode($value);

            update_post_meta($post_id, $key, $clean_value);
        }
    }
}
