<?php

namespace App\Blog;

use Symfony\Component\Validator\Constraints as Assert;

class CommentData
{
    // Sequentially : un nom vide n'affiche que « Indiquez votre nom. », pas aussi la longueur.
    #[Assert\Sequentially([
        new Assert\NotBlank(message: 'Indiquez votre nom.'),
        new Assert\Length(min: 2, max: 50, minMessage: 'Le nom doit contenir entre 2 et 50 caractères.', maxMessage: 'Le nom doit contenir entre 2 et 50 caractères.'),
    ])]
    public ?string $author = null {
        set(?string $value) => null === $value ? null : mb_trim($value);
    }

    #[Assert\Sequentially([
        new Assert\NotBlank(message: 'Écrivez un commentaire.'),
        new Assert\Length(max: 1000, maxMessage: 'Le commentaire ne doit pas dépasser 1000 caractères.'),
    ])]
    public ?string $content = null {
        set(?string $value) => null === $value ? null : mb_trim($value);
    }
}
