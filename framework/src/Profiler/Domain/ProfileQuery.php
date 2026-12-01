<?php

declare(strict_types=1);

namespace AIC\Profiler\Domain;

/**
 * One of the profiler's queries (#375), written for each database by `ProfileQueries`.
 */
enum ProfileQuery
{
    /** The list columns of each kept profile. */
    case Rows;

    /** The newest 100 that pass the list's filter. */
    case List;

    /** One browser's profiles from a given one on. */
    case Newer;

    /** One profile's own members. */
    case View;

    /** A profile's statements, in order. */
    case Statements;

    /** A profile's templates, in the order each finished. */
    case Components;

    /** A profile's calls to upstreams, in order. */
    case Calls;

    /** An object of strings in a profile, by name. */
    case Texts;

    /** A list of names in a profile, in order. */
    case Names;

    /** The same browser's request just before. */
    case Previous;

    /** The newest whole-document answer for a path. */
    case Full;

    /** Deletes all but the newest 500. */
    case Prune;
}
