<?php

declare(strict_types=1);

/**
 * Escapa dados antes de apresentá-los no HTML.
 */
function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}