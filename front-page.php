<?php
/**
 * The front page template
 *
 * @package  WordPress
 * @subpackage  Tatami
 */

$context = Timber::context();

$context['title'] = isset( $context['post'] ) ? $context['post']->title() : $context['site']->name;

Timber::render( 'front-page.twig', $context );
