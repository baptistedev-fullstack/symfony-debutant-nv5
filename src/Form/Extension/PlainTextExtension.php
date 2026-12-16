<?php

namespace App\Form\Extension;

use App\Form\PlainTextTransformer;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * Tous les champs texte (TextType et ses enfants : email, téléphone) et les
 * zones de texte refusent les saisies altérées. Seule la zone de texte
 * accepte les retours à la ligne et les tabulations.
 */
final class PlainTextExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [TextType::class, TextareaType::class];
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addViewTransformer(new PlainTextTransformer(
            $builder->getType()->getInnerType() instanceof TextareaType,
        ));
    }
}
