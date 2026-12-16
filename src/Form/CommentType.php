<?php

namespace App\Form;

use App\Blog\CommentData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CommentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Sequentially masque les contraintes au devineur de types : required est donc écrit,
        // et le contenu est une zone de texte.
        $builder
            ->add('author', null, [
                'label' => 'Nom',
                'required' => true,
                'attr' => ['maxlength' => 50, 'autocomplete' => 'name'],
                'invalid_message' => PlainTextTransformer::MESSAGE,
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Commentaire',
                'required' => true,
                'attr' => ['maxlength' => 1000],
                'invalid_message' => PlainTextTransformer::MESSAGE,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CommentData::class,
            'csrf_message' => 'Le formulaire a expiré, réessayez.',
            'extra_fields_message' => 'Le formulaire est invalide.',
            'invalid_message' => 'Le formulaire est invalide.',
            'post_max_size_message' => 'Le formulaire envoyé est trop volumineux.',
        ]);
    }
}
