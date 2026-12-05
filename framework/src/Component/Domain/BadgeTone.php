<?php

declare(strict_types=1);

namespace AIC\Component\Domain;

/**
 * A badge's colour (#416), rendered as the class `aic-badge--<tone>` the theme
 * styles; Accent, the default, adds no class. Further cases join with their
 * first caller.
 */
enum BadgeTone: string
{
    /** The theme's accent: a count or a tag with no meaning of its own. */
    case Accent = 'accent';

    /** Grey: inactive, off, not set. */
    case Neutral = 'neutral';

    /** Green: on, done, healthy. */
    case Success = 'success';
}
