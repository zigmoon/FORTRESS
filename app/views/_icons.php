<?php
/**
 * The icon set, included by every layout that renders a <head>.
 *
 * One monochrome mark, in every format a browser or an operating system asks
 * for: the .ico for legacy tabs and Windows pins, the PNG for the ones that
 * ignore SVG, the .svg for everything current. Black and white only — the accent
 * belongs to the page, not to the tab.
 */
?>
<link rel="icon" href="<?= e(asset('favicon.ico')) ?>" sizes="16x16 32x32 48x48">
<link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
<link rel="icon" href="<?= e(asset('favicon-32.png')) ?>" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="<?= e(asset('apple-touch-icon.png')) ?>" sizes="180x180">
<link rel="manifest" href="<?= e(asset('site.webmanifest')) ?>">
