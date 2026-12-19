<?php
/**
 * Three-state theme switcher (روشن / تاریک / سیستم).
 *
 * A segmented control rather than a toggle, because "system" is a real third
 * choice the requirements ask for and a two-state toggle cannot express it.
 * Rendered server-side with no active state; theme.js marks the active option
 * as soon as it runs, so the control never contradicts the painted theme.
 *
 * @var string $variant  'segment' (default) | 'compact'
 */
$variant = $variant ?? 'segment';
$options = [
    'light'  => ['برچسب' => 'روشن',  'icon' => 'bi-sun',            'title' => 'حالت روشن'],
    'dark'   => ['برچسب' => 'تاریک', 'icon' => 'bi-moon-stars',     'title' => 'حالت تاریک'],
    'system' => ['برچسب' => 'سیستم', 'icon' => 'bi-circle-half',    'title' => 'هماهنگ با سیستم'],
];
?>
<div class="mr-theme-switch mr-theme-switch--<?= e($variant) ?>" role="group" aria-label="انتخاب حالت نمایش">
    <?php foreach ($options as $mode => $opt): ?>
        <button type="button"
                class="mr-theme-switch__btn"
                data-theme-option="<?= e($mode) ?>"
                aria-pressed="false"
                title="<?= e($opt['title']) ?>">
            <i class="bi <?= e($opt['icon']) ?>" aria-hidden="true"></i>
            <?php if ($variant === 'segment'): ?>
                <span class="mr-theme-switch__label"><?= e($opt['برچسب']) ?></span>
            <?php else: ?>
                <span class="sr-only"><?= e($opt['برچسب']) ?></span>
            <?php endif; ?>
        </button>
    <?php endforeach; ?>
</div>
