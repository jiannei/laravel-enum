<?php

/*
 * This file is part of the Jiannei/laravel-enum.
 *
 * (c) Jiannei <jiannei@sinan.fun>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Jiannei\Enum\Laravel\Support\Attributes;

use Attribute;

/** @internal Marks the trait implementation that can share a resolver within a batch. */
#[Attribute(Attribute::TARGET_METHOD)]
final class UsesDefaultDescription {}
