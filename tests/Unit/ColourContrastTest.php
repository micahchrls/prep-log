<?php

/**
 * The colours app.css sets for a mode, by name without the dashes.
 *
 * @return array<string, string>
 */
$colours = function (string $selector): array {
    $css = (string) file_get_contents(__DIR__.'/../../resources/css/app.css');
    preg_match('/^'.preg_quote($selector).' \{(.*?)^\}/ms', $css, $block);
    preg_match_all('/--([\w-]+): (#[0-9a-f]{6});/', $block[1] ?? '', $found);

    return array_combine($found[1], $found[2]);
};

/** The WCAG contrast ratio of two colours. */
$contrast = function (string $one, string $other): float {
    $luminance = function (string $hex): float {
        [$red, $green, $blue] = array_map(function (string $pair): float {
            $share = hexdec($pair) / 255;

            return $share <= 0.04045 ? $share / 12.92 : (($share + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    };
    $pair = [$luminance($one), $luminance($other)];

    return (max($pair) + 0.05) / (min($pair) + 0.05);
};

it('uses the colours of the design', function (string $mode, array $expected) use ($colours) {
    expect($colours($mode))->toMatchArray($expected);
})->with([
    'light' => [':root', [
        'background' => '#f3f5f3', 'card' => '#ffffff', 'foreground' => '#121412', 'muted-foreground' => '#575e59',
        'primary' => '#3d6650', 'primary-foreground' => '#ffffff', 'chart-1' => '#5c8a6c', 'border' => '#e3e6ea',
        'input' => '#858c98', 'warning' => '#fbf1da', 'warning-border' => '#9a6a12', 'warning-foreground' => '#3d2b06',
    ]],
    'dark' => ['.dark', [
        'background' => '#090a09', 'card' => '#151715', 'foreground' => '#f1f3f1', 'muted-foreground' => '#a3aaa4',
        'primary' => '#8fb59a', 'primary-foreground' => '#0c110d', 'chart-1' => '#8fb59a', 'border' => '#272b28',
        'input' => '#7d857f', 'warning' => '#2a200d', 'warning-border' => '#c9993f', 'warning-foreground' => '#f4e2b8',
    ]],
]);

it('keeps text readable', function (string $mode, string $text, array $surfaces) use ($colours, $contrast) {
    $set = $colours($mode);

    foreach ($surfaces as $surface) {
        expect($contrast($set[$text], $set[$surface]))->toBeGreaterThanOrEqual(4.5, "{$text} on {$surface}");
    }
})->with([':root', '.dark'])->with([
    'main text' => ['foreground', ['background', 'card', 'popover', 'muted', 'accent', 'secondary']],
    'quiet text' => ['muted-foreground', ['background', 'card', 'popover', 'muted', 'accent']],
    'links and the current menu item' => ['primary', ['background', 'card', 'accent', 'sidebar', 'sidebar-accent']],
    'green buttons' => ['primary-foreground', ['primary']],
    'errors' => ['destructive-foreground', ['background', 'card', 'popover']],
    'warnings' => ['warning-foreground', ['warning']],
    'the menu' => ['sidebar-foreground', ['sidebar', 'sidebar-accent']],
]);

it('keeps the white text of delete buttons readable', function (string $mode) use ($colours, $contrast) {
    expect($contrast('#ffffff', $colours($mode)['destructive']))->toBeGreaterThanOrEqual(4.5);
})->with([':root', '.dark']);

it('keeps borders, chart lines and focus rings visible', function (string $mode, string $line) use ($colours, $contrast) {
    $set = $colours($mode);

    expect($contrast($set[$line], $set['background']))->toBeGreaterThanOrEqual(3.0)
        ->and($contrast($set[$line], $set['card']))->toBeGreaterThanOrEqual(3.0);
})->with([':root', '.dark'])->with(['input', 'ring', 'chart-1', 'chart-2', 'warning-border']);

it('shows the page background before the styles load', function () use ($colours) {
    $view = (string) file_get_contents(__DIR__.'/../../resources/views/app.blade.php');

    expect($view)->toContain('background-color: '.$colours(':root')['background'])
        ->toContain('background-color: '.$colours('.dark')['background']);
});
