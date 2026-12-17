<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\EventListener\DataContainer;

use Contao\System;

/**
 * Invokable label callback that calls the original callback and decorates its result.
 *
 * @internal
 */
final class I18nl10nLabelCallback
{
    public function __construct(
        private readonly mixed $vendorCallback,
        private readonly \Closure $decorator,
    ) {
    }

    public function __invoke(array $row, mixed $label = '', mixed ...$args): mixed
    {
        if (\is_array($this->vendorCallback)) {
            $label = System::importStatic($this->vendorCallback[0])->{$this->vendorCallback[1]}($row, $label, ...$args);
        } elseif (\is_callable($this->vendorCallback)) {
            $label = ($this->vendorCallback)($row, $label, ...$args);
        }

        return ($this->decorator)($row, $label);
    }
}
