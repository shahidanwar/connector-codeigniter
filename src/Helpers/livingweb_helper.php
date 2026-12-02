<?php

declare(strict_types=1);

use LivingWeb\CodeIgniter\Config\LivingWeb;
use LivingWeb\CodeIgniter\Tools\IdentityToken;
use Throwable;

if (! function_exists('livingweb_widget')) {
    /**
     * The async script tag that loads the assistant. Print it before
     * </body>. Returns an empty string when no widget key is configured, so
     * a misconfigured deploy is just a normal site.
     *
     * @param  array<string, string>  $attributes  extra data-livingweb-* attributes, e.g. ['title' => 'Ask us']
     */
    function livingweb_widget(array $attributes = [], ?string $locale = null): string
    {
        /** @var LivingWeb $config */
        $config = config('LivingWeb');

        if ($config->widgetKeyId === '') {
            return '';
        }

        $src = $config->widgetUrl !== '' ? $config->widgetUrl : rtrim($config->baseUrl, '/').'/widget.js';
        $locale ??= str_replace('_', '-', service('request')->getLocale());

        $attrs = ['key' => $config->widgetKeyId, 'locale' => $locale] + $attributes;
        if (! isset($attrs['identity']) && ($token = livingweb_identity_token()) !== null) {
            $attrs['identity'] = $token;
        }
        $html = '<script>window.LivingWeb=window.LivingWeb||{q:[],identify:function(t){this.q.push([\'identify\',t])},track:function(n,v){this.q.push([\'track\',n,v])}};</script>'
            .'<script async src="'.esc($src).'"';
        foreach ($attrs as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $html .= ' data-livingweb-'.esc((string) $name).'="'.esc((string) $value).'"';
        }

        return $html.'></script>';
    }
}

if (! function_exists('livingweb_identity_token')) {
    /**
     * An identity token for the signed-in user (identity.md), minted with
     * the connector secret. With no arguments it asks the configured
     * `identityResolver`; returns null when nobody is signed in or nothing
     * is configured. Never throws into the page.
     *
     * @param  array{email?: string|null, name?: string|null, claims?: array<string, scalar>, ttl?: int}  $options
     */
    function livingweb_identity_token(?string $subject = null, array $options = []): ?string
    {
        /** @var LivingWeb $config */
        $config = config('LivingWeb');
        if ($config->keyId === '' || $config->secret === '') {
            return null;
        }
        try {
            if ($subject === null) {
                if ($config->identityResolver === null || ! is_callable($config->identityResolver)) {
                    return null;
                }
                $resolved = call_user_func($config->identityResolver);
                if (! is_array($resolved) || ! isset($resolved[0])) {
                    return null;
                }
                $subject = (string) $resolved[0];
                $options = (array) ($resolved[1] ?? []);
            }
            $options += ['ttl' => $config->identityTtl, 'site' => $config->siteId !== '' ? $config->siteId : null];

            return (new IdentityToken($config->keyId, $config->secret))->mint($subject, $options);
        } catch (Throwable) {
            return null;
        }
    }
}
