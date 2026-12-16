<?php

namespace App\Form;

use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;

/**
 * Refuse, sans les modifier, l'UTF-8 invalide et les caractères de contrôle
 * (dont l'octet nul, que PostgreSQL ne peut pas stocker).
 *
 * @implements DataTransformerInterface<string, string>
 */
final class PlainTextTransformer implements DataTransformerInterface
{
    public const MESSAGE = 'Ce champ contient des caractères non autorisés.';

    public function __construct(private readonly bool $allowLineBreaks)
    {
    }

    public function transform(mixed $value): mixed
    {
        return $value;
    }

    public function reverseTransform(mixed $value): mixed
    {
        if (!\is_string($value)) {
            return $value;
        }

        $forbidden = $this->allowLineBreaks ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
        if (!mb_check_encoding($value, 'UTF-8') || preg_match($forbidden, $value)) {
            throw new TransformationFailedException(self::MESSAGE);
        }

        return $value;
    }
}
