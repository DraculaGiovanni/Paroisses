<?php

namespace App\Services;

use RuntimeException;

/**
 * Refus de l'éditeur de code, avec le statut HTTP à renvoyer et d'éventuels détails (ligne d'erreur…).
 */
class CodeException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(string $message, public readonly int $statut = 422, public readonly array $details = [])
    {
        parent::__construct($message);
    }
}
