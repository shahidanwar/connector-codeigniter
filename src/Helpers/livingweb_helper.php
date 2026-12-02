<?php

declare(strict_types=1);

/*
 * The 1.0 helper names, kept so existing views keep working. New code loads
 * the `servidge` helper and calls servidge_widget().
 */
helper('servidge');

if (! function_exists('livingweb_widget')) {
    /**
     * @deprecated 1.1 Use servidge_widget().
     *
     * @param  array<string, string>  $attributes
     */
    function livingweb_widget(array $attributes = [], ?string $locale = null): string
    {
        return servidge_widget($attributes, $locale);
    }
}

if (! function_exists('livingweb_identity_token')) {
    /**
     * @deprecated 1.1 Use servidge_identity_token().
     *
     * @param  array{email?: string|null, name?: string|null, claims?: array<string, scalar>, ttl?: int}  $options
     */
    function livingweb_identity_token(?string $subject = null, array $options = []): ?string
    {
        return servidge_identity_token($subject, $options);
    }
}
