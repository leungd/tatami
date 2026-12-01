<?php
/**
 * The Timber post class for a Professional.
 *
 * Shapes the Professional recipe's fields (recipes/acf/group_SITE_professional.json)
 * so templates present them without normalizing: every method returns an
 * array, empty when the field is blank or ACF is inactive. Registered for the
 * Professional post type in Tatami\Site::post_classes(), so it applies wherever
 * Timber loads a Professional, not only on its single page.
 *
 * A method named after a field shadows Timber's magic meta lookup:
 * `post.services` is the method; `post.meta('services')` is still the raw value.
 * PHP calls the method with parentheses: `$post->services` is Timber's raw
 * meta read, and it caches the raw value over the method for later Twig reads.
 * The site adds its own computed fields here as methods.
 *
 *   {% for row in post.education %}{{ row.school }}, {{ row.degree }}{% endfor %}
 *   {% for service in post.services %}<a href="{{ service.link }}">{{ service.title }}</a>{% endfor %}
 *
 * @package  WordPress
 * @subpackage  Tatami
 */

namespace Tatami;

use Timber\Post;
use Timber\Timber;

class Professional extends Post {
    /**
     * Rows with a school, each `{ school, degree, year }`, trimmed, in entry order.
     */
    public function education(): array {
        $rows = $this->meta( 'education' );
        if ( ! is_array( $rows ) ) {
            return [];
        }

        $education = [];
        foreach ( $rows as $row ) {
            $school = trim( (string) ( $row['school'] ?? '' ) );
            if ( '' === $school ) {
                continue;
            }
            $education[] = [
                'school' => $school,
                'degree' => trim( (string) ( $row['degree'] ?? '' ) ),
                'year'   => trim( (string) ( $row['year'] ?? '' ) ),
            ];
        }

        return $education;
    }

    /**
     * The published Services this person works in, as Timber posts, in the order chosen.
     */
    public function services(): array {
        $ids = $this->meta( 'services' );
        if ( ! is_array( $ids ) ) {
            return [];
        }

        $services = [];
        foreach ( $ids as $id ) {
            $service = Timber::get_post( (int) $id );
            if ( $service && 'publish' === $service->post_status ) {
                $services[] = $service;
            }
        }

        return $services;
    }

    /**
     * The profile link URLs, trimmed, blanks dropped.
     */
    public function profile_links(): array {
        $rows = $this->meta( 'profile_links' );
        if ( ! is_array( $rows ) ) {
            return [];
        }

        return array_values( array_filter( array_map( fn( $row ) => trim( (string) ( $row['url'] ?? '' ) ), $rows ) ) );
    }
}
